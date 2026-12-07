<?php

use App\Enums\CaseCategory;
use App\Enums\CaseType;
use App\Enums\DeadlineRule;
use App\Enums\DeadlineState;
use App\Enums\DecisionForm;
use App\Enums\Role;
use App\Enums\StageType;
use App\Filament\Admin\Resources\Cases\Pages\ViewCourtCase;
use App\Filament\Admin\Resources\Cases\RelationManagers\DeadlinesRelationManager;
use App\Models\CaseDeadline;
use App\Models\CaseStage;
use App\Models\CourtCase;
use App\Models\Reference\Judge;
use App\Notifications\DeadlinesExceeded;
use App\Services\Deadlines\DeadlineNotifier;
use App\Services\Profiles\ProfileStatistics;
use Filament\Facades\Filament;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    // "Today" is fixed so that the limits are exact: 1 September 2026 in Kosovo.
    Carbon::setTestNow(Carbon::parse('2026-09-01 10:00:00', 'Europe/Belgrade'));
});

afterEach(function () {
    Carbon::setTestNow();
});

/**
 * @param  array<string, mixed>  $values
 */
function datedStage(CourtCase $case, StageType $stage, string $date, array $values = []): CaseStage
{
    return CaseStage::query()->create(['case_id' => $case->id, 'stage' => $stage, 'date' => $date, ...$values]);
}

function limitOf(CourtCase $case, DeadlineRule $rule): ?CaseDeadline
{
    return CaseDeadline::query()->where('case_id', $case->id)->where('rule', $rule->value)->first();
}

it('gives each kind of case the limits of its own law; commercial cases follow the civil ones', function () {
    expect(DeadlineRule::forCategory(CaseCategory::Civil))->toBe([
        DeadlineRule::CivilJudgment, DeadlineRule::CivilAppeal, DeadlineRule::CivilAppealForwarding, DeadlineRule::CivilRevision, DeadlineRule::CivilProtection,
    ])
        ->and(DeadlineRule::forCategory(CaseCategory::Commercial))->toBe(DeadlineRule::forCategory(CaseCategory::Civil))
        ->and(DeadlineRule::forCategory(CaseCategory::Administrative))->toBe([DeadlineRule::AdminJudgmentDelivery, DeadlineRule::AdminAppeal])
        ->and(DeadlineRule::forCategory(CaseCategory::Criminal))->not->toContain(DeadlineRule::CivilJudgment)
        ->and(DeadlineRule::CivilJudgment->citation())->toBe('Neni 153.1 i LPK-së')
        ->and(DeadlineRule::AdminAppeal->citation())->toBe('Neni 73(2) i LKA-së')
        ->and(DeadlineRule::JudgmentDrafting->citation())->toBe('Neni 368 i KPP-së');

    app()->setLocale('en');

    expect(DeadlineRule::CivilRevision->citation())->toBe('Article 211.1 LCP');
});

it('applies the limit the law gives for each phase', function (CaseType $type, DeadlineRule $rule, StageType $start, string $due) {
    $case = CourtCase::factory()->type($type)->create();
    datedStage($case, $start, '2026-01-10');

    $row = limitOf($case, $rule);

    expect($row)->not->toBeNull()
        ->and($row->started_on->toDateString())->toBe('2026-01-10')
        ->and($row->due_on->toDateString())->toBe($due)
        ->and($row->state)->toBe(DeadlineState::Open)
        ->and($row->extended_due_on)->toBeNull();
})->with([
    'civil judgment: 15 days after the main hearing (Art. 153.1 LCP)' => [CaseType::Civil, DeadlineRule::CivilJudgment, StageType::CivilMainHearing, '2026-01-25'],
    'commercial judgment: the same 15 days' => [CaseType::Economic, DeadlineRule::CivilJudgment, StageType::CivilMainHearing, '2026-01-25'],
    'appeal sent on: 7 days (Art. 188.1 LCP)' => [CaseType::Civil, DeadlineRule::CivilAppealForwarding, StageType::CivilAppealFiled, '2026-01-17'],
    'administrative judgment delivered: 30 days (Art. 62(3) LAC)' => [CaseType::Administrative, DeadlineRule::AdminJudgmentDelivery, StageType::AdminJudgmentAnnounced, '2026-02-09'],
]);

it('follows the stages of a civil case: met, late, and exceeded while open', function () {
    $case = CourtCase::factory()->type(CaseType::Civil)->create();
    datedStage($case, StageType::CivilMainHearing, '2026-06-01');

    expect(limitOf($case, DeadlineRule::CivilJudgment)->state)->toBe(DeadlineState::Open)
        ->and(limitOf($case, DeadlineRule::CivilJudgment)->status())->toBe('overdue');

    $drafted = datedStage($case, StageType::CivilJudgmentDrafted, '2026-06-12');

    expect(limitOf($case, DeadlineRule::CivilJudgment)->state)->toBe(DeadlineState::Met)
        ->and(limitOf($case, DeadlineRule::CivilJudgment)->ended_on->toDateString())->toBe('2026-06-12');

    $drafted->update(['date' => '2026-06-30']);

    expect(limitOf($case, DeadlineRule::CivilJudgment)->state)->toBe(DeadlineState::Late)
        ->and(limitOf($case, DeadlineRule::CivilJudgment)->statusLabel('en'))->toBe('Finished late · 14 days');

    // The day the judgment was sent ends the phase when the day it was drafted is not recorded.
    $drafted->delete();
    datedStage($case, StageType::CivilJudgmentSent, '2026-06-14');

    expect(limitOf($case, DeadlineRule::CivilJudgment)->state)->toBe(DeadlineState::Met);
});

it('has no judgment limit when the case ends with a ruling (a settlement or a withdrawal)', function () {
    $case = CourtCase::factory()->type(CaseType::Civil)->create();
    datedStage($case, StageType::CivilMainHearing, '2026-06-01');
    $decision = datedStage($case, StageType::CivilDecisionAnnounced, '2026-06-01', ['decision_form' => DecisionForm::Ruling]);

    expect(limitOf($case, DeadlineRule::CivilJudgment))->toBeNull();

    $decision->update(['decision_form' => DecisionForm::Judgment]);

    expect(limitOf($case, DeadlineRule::CivilJudgment))->not->toBeNull();
});

it('checks a party\'s filing only once it is recorded: filed in time or late', function () {
    $case = CourtCase::factory()->type(CaseType::Civil)->create();
    datedStage($case, StageType::CivilJudgmentSent, '2026-03-01');

    // Nobody has to appeal: no limit runs and nothing can be exceeded.
    expect(limitOf($case, DeadlineRule::CivilAppeal))->toBeNull()
        ->and(limitOf($case, DeadlineRule::CivilProtection))->toBeNull();

    $appeal = datedStage($case, StageType::CivilAppealFiled, '2026-03-12');

    expect(limitOf($case, DeadlineRule::CivilAppeal)->state)->toBe(DeadlineState::Met)
        ->and(limitOf($case, DeadlineRule::CivilAppeal)->due_on->toDateString())->toBe('2026-03-16')
        ->and(limitOf($case, DeadlineRule::CivilAppeal)->statusLabel('en'))->toBe('Filed in time')
        // The court's own limit to send the appeal on starts with it.
        ->and(limitOf($case, DeadlineRule::CivilAppealForwarding)->due_on->toDateString())->toBe('2026-03-19');

    $appeal->update(['date' => '2026-03-20']);

    expect(limitOf($case, DeadlineRule::CivilAppeal)->state)->toBe(DeadlineState::Late)
        ->and(limitOf($case, DeadlineRule::CivilAppeal)->statusLabel('sq'))->toBe('Paraqitur me vonesë · 4 ditë');

    // A revision counts from the second-instance decision reaching the parties; protection of legality too.
    datedStage($case, StageType::CivilAppealDecision, '2026-05-01');
    datedStage($case, StageType::CivilAppealDecisionDelivered, '2026-05-10');
    datedStage($case, StageType::CivilRevisionFiled, '2026-06-05');
    datedStage($case, StageType::CivilProtectionRequested, '2026-08-20');

    expect(limitOf($case, DeadlineRule::CivilRevision)->due_on->toDateString())->toBe('2026-06-09')
        ->and(limitOf($case, DeadlineRule::CivilRevision)->state)->toBe(DeadlineState::Met)
        ->and(limitOf($case, DeadlineRule::CivilProtection)->start_stage)->toBe(StageType::CivilAppealDecisionDelivered)
        ->and(limitOf($case, DeadlineRule::CivilProtection)->due_on->toDateString())->toBe('2026-08-10')
        ->and(limitOf($case, DeadlineRule::CivilProtection)->state)->toBe(DeadlineState::Late);
});

it('applies the Law on Administrative Conflicts only to phases from 10 January 2025', function () {
    $old = CourtCase::factory()->type(CaseType::Administrative)->create();
    datedStage($old, StageType::AdminJudgmentAnnounced, '2024-12-02');
    datedStage($old, StageType::AdminJudgmentReceived, '2025-01-20');
    datedStage($old, StageType::AdminAppealFiled, '2025-02-28');

    // The judgment followed the old law; the appeal, counted from the day the judgment arrived, the new one.
    expect(limitOf($old, DeadlineRule::AdminJudgmentDelivery))->toBeNull()
        ->and(limitOf($old, DeadlineRule::AdminAppeal)->state)->toBe(DeadlineState::Late);

    $case = CourtCase::factory()->type(CaseType::Administrative)->create();
    datedStage($case, StageType::AdminJudgmentAnnounced, '2026-02-02');
    datedStage($case, StageType::AdminJudgmentReceived, '2026-02-20');

    expect(limitOf($case, DeadlineRule::AdminJudgmentDelivery)->state)->toBe(DeadlineState::Met)
        ->and(limitOf($case, DeadlineRule::AdminAppeal))->toBeNull();

    datedStage($case, StageType::AdminAppealFiled, '2026-03-06');

    expect(limitOf($case, DeadlineRule::AdminAppeal)->state)->toBe(DeadlineState::Met)
        ->and(limitOf($case, DeadlineRule::AdminAppeal)->rule->citation())->toBe('Neni 73(2) i LKA-së');
});

it('notifies about the court\'s limits but never about a party\'s filing', function () {
    Notification::fake();
    $editor = userWithRole(Role::Editor);

    $case = CourtCase::factory()->type(CaseType::Civil)->create();
    datedStage($case, StageType::CivilJudgmentSent, '2026-07-01');
    datedStage($case, StageType::CivilAppealFiled, '2026-08-01');      // 16 days late
    datedStage($case, StageType::CivilAppealForwarded, '2026-08-05');  // in time

    expect(app(DeadlineNotifier::class)->notify()['deadlines'])->toBe(0);
    Notification::assertNothingSentTo($editor);

    $other = CourtCase::factory()->type(CaseType::Civil)->create();
    datedStage($other, StageType::CivilMainHearing, '2026-08-01');     // judgment due 16 August, still not drafted

    expect(app(DeadlineNotifier::class)->notify()['deadlines'])->toBe(1);
    Notification::assertSentTo($editor, DeadlinesExceeded::class, fn (DeadlinesExceeded $notification): bool => str_contains(implode(' ', $notification->lines('sq')), '153.1 i LPK-së')
        && str_contains(implode(' ', $notification->lines('sq')), (string) $other->court_case_number));
});

it('counts only the court\'s limits in a judge\'s profile', function () {
    $judge = Judge::query()->create(['name' => 'Gjyqtari Testi', 'court_id' => basicCourt()->id]);
    $case = CourtCase::factory()->approved()->type(CaseType::Civil)->create(['court_id' => $judge->court_id, 'judge_id' => $judge->id]);
    datedStage($case, StageType::CivilMainHearing, '2026-01-05');
    datedStage($case, StageType::CivilJudgmentSent, '2026-01-15');
    datedStage($case, StageType::CivilAppealFiled, '2026-02-20');      // the party was late, not the judge
    datedStage($case, StageType::CivilAppealForwarded, '2026-02-24');

    $deadlines = app(ProfileStatistics::class)->judge($judge)['deadlines'];

    expect(limitOf($case, DeadlineRule::CivilAppeal)->state)->toBe(DeadlineState::Late)
        ->and($deadlines['met'])->toBe(2)
        ->and($deadlines['late'])->toBe(0)
        ->and(collect($deadlines['rows'])->pluck('label')->all())->toBe([DeadlineRule::CivilJudgment->getLabel(), DeadlineRule::CivilAppealForwarding->getLabel()])
        ->and(DeadlineRule::courtValues())->not->toContain(DeadlineRule::CivilAppeal->value)
        ->and(DeadlineRule::courtValues())->not->toContain(DeadlineRule::AdminAppeal->value);
});

it('shows the limits inside a civil case', function () {
    $this->actingAs(userWithRole(Role::Editor));

    $case = CourtCase::factory()->type(CaseType::Civil)->create();
    datedStage($case, StageType::CivilJudgmentSent, '2026-03-01');
    datedStage($case, StageType::CivilAppealFiled, '2026-03-20');

    expect(DeadlinesRelationManager::canViewForRecord($case, ViewCourtCase::class))->toBeTrue();

    Livewire::test(DeadlinesRelationManager::class, ['ownerRecord' => $case, 'pageClass' => ViewCourtCase::class])
        ->assertCanSeeTableRecords([limitOf($case, DeadlineRule::CivilAppeal), limitOf($case, DeadlineRule::CivilAppealForwarding)])
        ->assertSee('Paraqitur me vonesë')
        ->assertSee('Neni 176.1 i LPK-së')
        ->assertSee(__('deadlines.case_help_other'));
});
