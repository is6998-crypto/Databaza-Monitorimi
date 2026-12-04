<?php

use App\Enums\CaseType;
use App\Enums\Gender;
use App\Enums\Instance;
use App\Enums\Role;
use App\Enums\SentenceKind;
use App\Enums\StageOutcome;
use App\Enums\StageType;
use App\Enums\WorkflowStatus;
use App\Filament\Admin\Resources\Cases\Pages\ViewCourtCase;
use App\Filament\Admin\Resources\Reference\Judges\JudgeResource;
use App\Filament\Admin\Resources\Reference\Judges\Pages\ViewJudge;
use App\Filament\Admin\Resources\Reference\Monitors\MonitorResource;
use App\Filament\Admin\Resources\Reference\Profiles\ProfileCasesRelationManager;
use App\Filament\Admin\Resources\Reference\Prosecutors\ProsecutorResource;
use App\Models\CaseParty;
use App\Models\CaseStage;
use App\Models\CourtCase;
use App\Models\Hearing;
use App\Models\Reference\Judge;
use App\Models\Reference\Prosecutor;
use App\Models\Sentence;
use App\Services\Profiles\ProfileStatistics;
use App\Support\LocaleMenu;
use Filament\Facades\Filament;
use Livewire\Livewire;

/*
| Profiles of judges, prosecutors and monitors: their cases for staff, their statistics for the people who analyse
| the data, a monitor's own workload for the monitor.
*/

beforeEach(function () {
    Filament::setCurrentPanel('admin');
});

/**
 * An approved criminal case of the person, with one accused and, optionally, a first-instance judgment.
 *
 * @param  array<string, mixed>  $attributes
 */
function judgedCase(array $attributes, ?StageOutcome $outcome, Gender $gender = Gender::Male): CourtCase
{
    $case = CourtCase::factory()->approved()->type(CaseType::CriminalCorruption)->create(['court_id' => basicCourt()->id, ...$attributes]);
    CaseParty::factory()->create(['case_id' => $case->id, 'gender' => $gender]);

    if ($outcome !== null) {
        CaseStage::query()->create(['case_id' => $case->id, 'stage' => StageType::JudgmentAnnounced, 'date' => '2026-05-01', 'outcome' => $outcome]);
    }

    return $case;
}

function approvedHearing(CourtCase $case, array $attributes = []): Hearing
{
    $hearing = Hearing::factory()->forCase($case)->make($attributes);
    $hearing->status = WorkflowStatus::Approved;
    $hearing->save();

    return $hearing;
}

it('counts a judge\'s approved cases, judgments and the accused by trait', function () {
    $judge = Judge::query()->create(['name' => 'Gjyqtari Testi', 'court_id' => basicCourt()->id]);

    foreach ([StageOutcome::Convicting, StageOutcome::Convicting, StageOutcome::Convicting, StageOutcome::Convicting] as $outcome) {
        judgedCase(['judge_id' => $judge->id], $outcome);
    }
    judgedCase(['judge_id' => $judge->id], StageOutcome::Acquitting, Gender::Female);
    judgedCase(['judge_id' => $judge->id], StageOutcome::Acquitting);
    judgedCase(['judge_id' => $judge->id], null);

    // Not approved: never counted.
    CourtCase::factory()->type(CaseType::CriminalCorruption)->create(['judge_id' => $judge->id]);

    $case = CourtCase::query()->where('judge_id', $judge->id)->whereIn('status', ['approved'])->first();
    approvedHearing($case, ['judge_id' => $judge->id, 'was_postponed' => true, 'postponement_reasons' => ['judge']]);
    approvedHearing($case, ['judge_id' => $judge->id, 'was_postponed' => false]);

    $stats = app(ProfileStatistics::class)->judge($judge);
    $verdicts = collect($stats['verdicts']['rows'])->keyBy('key');
    $gender = collect($stats['accused']['gender'])->keyBy('label');

    expect($stats['headline']['cases'])->toBe(7)
        ->and($stats['headline']['hearings'])->toBe(2)
        ->and($stats['verdicts']['total'])->toBe(6)
        ->and($verdicts['convicting']['count'])->toBe(4)
        ->and($verdicts['convicting']['rate'])->toBe(66.7)
        ->and($stats['conduct']['postponed'])->toBe(1)
        // Two hearings are too few for a share.
        ->and($stats['conduct']['postponed_rate'])->toBeNull()
        ->and($gender[Gender::Male->getLabel()])->toMatchArray(['accused' => 6, 'judged' => 5, 'convicted' => 4, 'acquitted' => 1, 'rate' => 80.0])
        // One woman: counts are shown, the share is not.
        ->and($gender[Gender::Female->getLabel()])->toMatchArray(['accused' => 1, 'judged' => 1, 'convicted' => 0, 'acquitted' => 1, 'rate' => null]);
});

it('compares the sentences a prosecutor asked for with the ones imposed, and counts postponements they caused', function () {
    $prosecutor = Prosecutor::query()->create(['name' => 'Prokurori Testi']);

    foreach ([24, 36, 12, 48, 30] as $index => $months) {
        $case = judgedCase(['prosecutor_id' => $prosecutor->id], StageOutcome::Convicting);
        $party = CaseParty::query()->where('case_id', $case->id)->firstOrFail();
        Sentence::query()->create(['case_id' => $case->id, 'case_party_id' => $party->id, 'kind' => SentenceKind::Requested, 'instance' => Instance::FirstInstance, 'prison_months' => $months]);
        Sentence::query()->create(['case_id' => $case->id, 'case_party_id' => $party->id, 'kind' => SentenceKind::Imposed, 'instance' => Instance::FirstInstance, 'prison_months' => intdiv($months, 2)]);

        approvedHearing($case, ['prosecutor_id' => $prosecutor->id, 'was_postponed' => $index < 2, 'postponement_reasons' => $index < 2 ? ['prosecutor'] : null]);
    }

    $stats = app(ProfileStatistics::class)->prosecutor($prosecutor);

    expect($stats['requested']['avg_prison'])->toBe(30.0)
        ->and($stats['sentences']['avg_prison'])->toBe(15.0)
        ->and($stats['caused']['postponed'])->toBe(2)
        ->and($stats['caused']['postponed_rate'])->toBe(40.0);
});

it('shows the statistics to editors and analysts, and only the cases to monitors', function () {
    [$mine, $other] = [basicCourt(0), basicCourt(1)];
    $judge = Judge::query()->create(['name' => 'Gjyqtari Profil', 'court_id' => $mine->id]);
    $visible = judgedCase(['judge_id' => $judge->id, 'court_id' => $mine->id, 'court_case_number' => 'PKR.nr.111/2026'], StageOutcome::Convicting);
    $hidden = judgedCase(['judge_id' => $judge->id, 'court_id' => $other->id, 'court_case_number' => 'PKR.nr.222/2026'], StageOutcome::Acquitting);

    foreach ([Role::Editor, Role::Analyst] as $role) {
        $this->actingAs(userWithRole($role));
        Livewire::test(ViewJudge::class, ['record' => $judge->getRouteKey()])
            ->assertOk()
            ->assertSeeHtml('data-conviction-rate')
            ->assertSeeHtml('data-profile-panel="accused"')
            ->assertSee(__('profiles.note', ['minimum' => 5]));
    }

    $monitor = monitorUser([$mine->id]);
    $this->actingAs($monitor);

    expect($monitor->can('view', $judge))->toBeTrue()
        ->and($monitor->can('viewAny', Judge::class))->toBeFalse()
        ->and($monitor->can('viewStatistics', Judge::class))->toBeFalse();

    $this->get(JudgeResource::getUrl('view', ['record' => $judge]))->assertOk();

    Livewire::test(ViewJudge::class, ['record' => $judge->getRouteKey()])
        ->assertSee(__('profiles.no_statistics'))
        ->assertDontSeeHtml('data-conviction-rate');

    Livewire::test(ProfileCasesRelationManager::class, ['ownerRecord' => $judge, 'pageClass' => ViewJudge::class])
        ->assertCanSeeTableRecords([$visible])
        ->assertCanNotSeeTableRecords([$hidden]);
});

it('keeps profiles away from researchers', function () {
    $judge = Judge::query()->create(['name' => 'Gjyqtari Mbyllur']);
    $researcher = researcher();

    expect($researcher->can('view', $judge))->toBeFalse()
        ->and($researcher->can('view', Prosecutor::query()->create(['name' => 'Prokurori Mbyllur'])))->toBeFalse();
});

it('lets a monitor see their own profile but not a colleague\'s, and editors see everyone\'s', function () {
    $court = basicCourt();
    $monitor = monitorUser([$court->id]);
    $colleague = monitorUser([$court->id]);

    $case = CourtCase::factory()->create(['court_id' => $court->id, 'assigned_monitor_id' => $monitor->monitor->id]);
    approvedHearing($case, ['monitor_id' => $monitor->monitor->id, 'hearing_date' => now()->subDays(10)->toDateString()]);

    $this->actingAs($monitor)->get(MonitorResource::getUrl('view', ['record' => $monitor->monitor]))
        ->assertOk()
        ->assertSee(__('profiles.monitor.missing'));
    $this->get(MonitorResource::getUrl('view', ['record' => $colleague->monitor]))->assertForbidden();

    $this->actingAs(userWithRole(Role::Editor))->get(MonitorResource::getUrl('view', ['record' => $monitor->monitor]))->assertOk();

    $stats = app(ProfileStatistics::class)->monitor($monitor->monitor);
    expect($stats['cases'])->toBe(1)
        ->and($stats['hearings'])->toBe(1)
        ->and($stats['missing_reports'])->toBe(1);
});

it('opens profiles from the reference lists and from the case page', function () {
    $this->actingAs(userWithRole(Role::Editor));
    $judge = Judge::query()->create(['name' => 'Gjyqtari Lidhje', 'court_id' => basicCourt()->id]);
    $prosecutor = Prosecutor::query()->create(['name' => 'Prokurori Lidhje']);
    $case = CourtCase::factory()->type(CaseType::CriminalCorruption)->create(['judge_id' => $judge->id, 'prosecutor_id' => $prosecutor->id]);

    expect(JudgeResource::profileUrl($judge))->toBe(JudgeResource::getUrl('view', ['record' => $judge]))
        ->and(ProsecutorResource::profileUrl($prosecutor))->toBe(ProsecutorResource::getUrl('view', ['record' => $prosecutor]));

    Livewire::test(ViewCourtCase::class, ['record' => $case->getRouteKey()])
        ->assertSeeHtml(JudgeResource::getUrl('view', ['record' => $judge]))
        ->assertSeeHtml(ProsecutorResource::getUrl('view', ['record' => $prosecutor]));
});

it('offers every supported language in the panel menu', function () {
    app()->setLocale('sq');

    $labels = collect(LocaleMenu::items())->filter(fn ($action) => $action->isVisible())->map(fn ($action) => $action->getLabel())->values()->all();

    expect($labels)->toBe(['English', 'Srpski']);
});
