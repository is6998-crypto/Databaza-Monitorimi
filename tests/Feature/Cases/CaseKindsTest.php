<?php

use App\Enums\AdministrativeDecision;
use App\Enums\AdministrativeRemedy;
use App\Enums\Appellant;
use App\Enums\CaseCategory;
use App\Enums\CaseType;
use App\Enums\DecisionForm;
use App\Enums\DecisionKind;
use App\Enums\Gender;
use App\Enums\HearingType;
use App\Enums\Participant;
use App\Enums\PartyRole;
use App\Enums\PartyType;
use App\Enums\Role;
use App\Enums\StageOutcome;
use App\Enums\StageType;
use App\Filament\Admin\Resources\Cases\CourtCaseResource;
use App\Filament\Admin\Resources\Cases\Pages\ViewCourtCase;
use App\Filament\Admin\Resources\Cases\RelationManagers\PartiesRelationManager;
use App\Filament\Admin\Resources\Cases\RelationManagers\StagesRelationManager;
use App\Models\AdministrativeCaseDetail;
use App\Models\CaseParty;
use App\Models\CaseStage;
use App\Models\CourtCase;
use App\Models\Hearing;
use App\Models\Reference\Court;
use App\Models\Reference\DisputeType;
use App\Models\Reference\Institution;
use App\Models\User;
use App\Support\HearingRules;
use App\Support\StageRail;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Livewire\Livewire;

/*
| Civil, commercial and administrative cases follow the criminal pattern: a short case form, parties per role,
| stages with a date and an outcome, hearings with the answers that fit the kind of case.
*/

beforeEach(function () {
    Filament::setCurrentPanel('admin');
});

function kindWorkspace(string $manager, CourtCase $case)
{
    return Livewire::test($manager, ['ownerRecord' => $case, 'pageClass' => ViewCourtCase::class]);
}

it('offers each kind of case its own stages, and commercial cases the civil ones', function () {
    $values = fn (?CaseCategory $category): array => array_map(fn (StageType $stage): string => $stage->value, StageType::forCategory($category));

    expect($values(CaseCategory::Civil))->each->toStartWith('civil_')
        ->and($values(CaseCategory::Commercial))->toBe($values(CaseCategory::Civil))
        ->and($values(CaseCategory::Administrative))->each->toStartWith('admin_')
        ->and(array_filter($values(CaseCategory::Criminal), fn (string $value): bool => str_starts_with($value, 'civil_') || str_starts_with($value, 'admin_')))->toBe([])
        ->and(StageType::CivilDecisionAnnounced->outcomes())->toContain(StageOutcome::Settled, StageOutcome::Withdrawn)
        ->and(StageType::AdminSupremeDecision->outcomes())->toContain(StageOutcome::Reinstated)
        ->and(StageType::CivilAppealFiled->needsAppellant())->toBeTrue();
});

it('records a civil decision with its form and kind, and clears answers that do not fit the stage', function () {
    $this->actingAs(userWithRole(Role::Editor));
    $case = CourtCase::factory()->create(['type' => CaseType::Civil]);

    kindWorkspace(StagesRelationManager::class, $case)
        ->mountAction(TestAction::make('create')->table())
        ->assertFormFieldExists('stage', fn (Select $field): bool => array_keys($field->getOptions()) === array_map(fn (StageType $stage): string => $stage->value, StageType::forCategory(CaseCategory::Civil)))
        ->fillForm([
            'stage' => StageType::CivilDecisionAnnounced->value,
            'date' => '2025-05-10',
            'outcome' => StageOutcome::PartiallyApproved->value,
            'decision_form' => DecisionForm::Judgment->value,
            'decision_kinds' => [DecisionKind::Partial->value],
        ])
        ->callMountedAction()
        ->assertHasNoActionErrors();

    $stage = $case->stages()->sole();
    expect($stage->decision_form)->toBe(DecisionForm::Judgment)
        ->and($stage->decision_kinds)->toBe(['partial']);

    // The model drops answers a stage does not ask for, whatever sends them.
    $filed = CaseStage::query()->create(['case_id' => $case->id, 'stage' => StageType::CivilLawsuitFiled, 'date' => '2025-01-10', 'decision_form' => DecisionForm::Ruling, 'appellant' => Appellant::Plaintiff]);
    expect($filed->decision_form)->toBeNull()->and($filed->appellant)->toBeNull();
});

it('proposes the Court of Appeals for a civil appeal decision', function () {
    $this->actingAs(userWithRole(Role::Editor));
    $case = CourtCase::factory()->create(['type' => CaseType::Civil]);

    kindWorkspace(StagesRelationManager::class, $case)
        ->mountAction(TestAction::make('create')->table())
        ->fillForm(['stage' => StageType::CivilAppealDecision->value])
        ->assertSchemaStateSet(['court_id' => Court::query()->where('code', 'GJA')->value('id')]);
});

it('gives civil cases plaintiffs and respondents, administrative cases plaintiffs and requesters', function () {
    expect(PartyRole::forCategory(CaseCategory::Civil))->toBe([PartyRole::Plaintiff, PartyRole::Respondent])
        ->and(PartyRole::forCategory(CaseCategory::Commercial))->toBe([PartyRole::Plaintiff, PartyRole::Respondent])
        ->and(PartyRole::forCategory(CaseCategory::Administrative))->toBe([PartyRole::Plaintiff, PartyRole::Requester])
        ->and(PartyType::forRole(PartyRole::Plaintiff, CaseCategory::Administrative))->toContain(PartyType::Ombudsperson)
        ->and(PartyType::forRole(PartyRole::Requester, CaseCategory::Administrative))->toContain(PartyType::Lawyer);

    $this->actingAs(userWithRole(Role::Editor));
    $case = CourtCase::factory()->create(['type' => CaseType::Administrative]);

    kindWorkspace(PartiesRelationManager::class, $case)
        ->mountAction(TestAction::make('create')->table())
        ->assertFormFieldExists('role', fn (Select $field): bool => array_keys($field->getOptions()) === ['plaintiff', 'requester'])
        ->fillForm(['role' => PartyRole::Plaintiff->value, 'party_type' => PartyType::Ngo->value, 'name' => 'OJQ Provë', 'representation' => ['lawyer']])
        ->assertFormFieldHidden('gender')
        ->callMountedAction()
        ->assertHasNoActionErrors();

    $party = $case->parties()->sole();
    expect($party->party_type)->toBe(PartyType::Ngo)
        ->and($party->representation)->toBe(['lawyer'])
        ->and($party->gender)->toBeNull();
});

it('shows the party name when a party is edited', function () {
    $this->actingAs(userWithRole(Role::Editor));
    $case = CourtCase::factory()->create(['type' => CaseType::Civil]);
    $party = CaseParty::factory()->create(['case_id' => $case->id, 'role' => PartyRole::Plaintiff, 'party_type' => PartyType::NaturalPerson, 'name' => 'Drita Provaj']);

    kindWorkspace(PartiesRelationManager::class, $case)
        ->mountAction(TestAction::make('edit')->table($party))
        ->assertSchemaStateSet(['name' => 'Drita Provaj'])
        ->callMountedAction()
        ->assertHasNoActionErrors();

    expect($party->fresh()?->name)->toBe('Drita Provaj');
});

it('keeps criminal answers off civil parties and a gender off organisations', function () {
    $case = CourtCase::factory()->create(['type' => CaseType::Civil]);

    $party = CaseParty::factory()->create([
        'case_id' => $case->id,
        'role' => PartyRole::Respondent,
        'party_type' => PartyType::LegalPerson,
        'gender' => Gender::Male,
        'counsel_at_police' => true,
    ]);

    expect($party->gender)->toBeNull()
        ->and($party->counsel_at_police)->toBeNull()
        ->and($party->party_type)->toBe(PartyType::LegalPerson);
});

it('validates hearing answers against the kind of case', function () {
    $valid = fn (CaseCategory $category, array $data): bool => Validator::make($data, HearingRules::rules($category))->passes();
    $base = ['client_uuid' => (string) Str::uuid(), 'case_id' => CourtCase::factory()->create()->id, 'hearing_date' => '2025-03-01', 'venue' => 'courtroom', 'started_late' => false, 'was_postponed' => false, 'interpretation_needed' => false, 'phone_used' => false];

    expect($valid(CaseCategory::Civil, [...$base, 'hearing_type' => HearingType::MainHearing->value, 'participants' => [Participant::Plaintiff->value, Participant::Respondent->value]]))->toBeTrue()
        ->and($valid(CaseCategory::Civil, [...$base, 'hearing_type' => HearingType::MainTrial->value]))->toBeFalse()
        ->and($valid(CaseCategory::Civil, [...$base, 'hearing_type' => HearingType::MainHearing->value, 'participants' => [Participant::Prosecutor->value]]))->toBeFalse()
        ->and($valid(CaseCategory::Administrative, [...$base, 'hearing_type' => HearingType::FirstReview->value]))->toBeTrue()
        ->and($valid(CaseCategory::Administrative, [...$base, 'hearing_type' => HearingType::Preparatory->value]))->toBeFalse()
        ->and($valid(CaseCategory::Criminal, [...$base, 'hearing_type' => HearingType::MainTrial->value, 'participants' => [Participant::Prosecutor->value]]))->toBeTrue();
});

it('refuses criminal answers for a civil hearing synced from the monitor app', function () {
    $court = basicCourt();
    $user = monitorUser([$court->id]);
    $case = CourtCase::factory()->create(['court_id' => $court->id, 'type' => CaseType::Civil]);
    $payload = [
        'client_uuid' => (string) Str::uuid(),
        'case_id' => $case->id,
        'hearing_date' => Carbon::now('Europe/Belgrade')->subDay()->toDateString(),
        'venue' => 'courtroom',
        'is_public' => true,
        'started_late' => false,
        'was_postponed' => false,
        'interpretation_needed' => false,
        'phone_used' => false,
        'present_party_ids' => [],
    ];

    $this->actingAs($user)
        ->postJson('/m/api/hearings', [...$payload, 'hearing_type' => 'main_trial', 'participants' => ['judge', 'prosecutor']])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['hearing_type', 'participants.1']);

    $response = $this->actingAs($user)
        ->postJson('/m/api/hearings', [...$payload, 'hearing_type' => 'main_hearing', 'participants' => ['judge', 'plaintiff'], 'plea_agreement' => true])
        ->assertCreated();

    $hearing = Hearing::query()->findOrFail($response->json('id'));
    expect($hearing->hearing_type)->toBe(HearingType::MainHearing)
        ->and($hearing->plea_agreement)->toBeNull()
        ->and($hearing->prosecutor_id)->toBeNull();

    $bootstrap = $this->actingAs($user)->getJson('/m/api/bootstrap')->assertOk();
    expect($bootstrap->json('category_options.civil.hearing_types'))->toHaveKey('main_hearing')->not->toHaveKey('main_trial')
        ->and(collect($bootstrap->json('cases'))->firstWhere('id', $case->id)['category'] ?? null)->toBe('civil');
});

it('clears the administrative answers that a silent administration or a missing remedy rule out', function () {
    $case = CourtCase::factory()->create(['type' => CaseType::Administrative]);

    $details = AdministrativeCaseDetail::query()->create([
        'case_id' => $case->id,
        'first_instance_decision' => AdministrativeDecision::NoDecision,
        'first_instance_decision_date' => '2024-01-01',
        'decision_reasoned' => true,
        'legal_remedy' => AdministrativeRemedy::None,
        'legal_remedy_date' => '2024-02-01',
        'second_instance_outcome' => AdministrativeDecision::Rejected,
    ]);

    expect($details->first_instance_decision_date)->toBeNull()
        ->and($details->decision_reasoned)->toBeNull()
        ->and($details->legal_remedy_date)->toBeNull()
        ->and($details->second_instance_outcome)->toBeNull();
});

it('lists the dispute types of each kind and lets monitors add an institution', function () {
    $codes = fn (CaseCategory $category): array => DisputeType::hearingCategory(DisputeType::query(), $category)->pluck('code')->all();

    expect($codes(CaseCategory::Civil))->toContain('property', 'family', 'contract')->not->toContain('insolvency')
        ->and($codes(CaseCategory::Commercial))->toContain('insolvency', 'contract')->not->toContain('family');

    /** @var User $monitor */
    $monitor = monitorUser([basicCourt()->id]);
    expect($monitor->can('create', Institution::class))->toBeTrue()
        ->and($monitor->can('create', DisputeType::class))->toBeFalse()
        ->and(userWithRole(Role::Analyst)->can('create', Institution::class))->toBeFalse();
});

it('draws the civil and administrative path on the case rail', function () {
    $civil = CourtCase::factory()->create(['type' => CaseType::Economic]);
    CaseStage::query()->create(['case_id' => $civil->id, 'stage' => StageType::CivilLawsuitFiled, 'date' => '2024-01-10']);
    CaseStage::query()->create(['case_id' => $civil->id, 'stage' => StageType::CivilMainHearing, 'date' => '2024-05-10']);

    $rail = collect(StageRail::for($civil->fresh()))->pluck('state', 'key')->all();
    expect($rail)->toBe(['lawsuit' => 'done', 'preparation' => 'skipped', 'main_hearing' => 'current', 'decision' => 'todo', 'appeal' => 'todo', 'supreme' => 'todo', 'execution' => 'todo']);

    $administrative = CourtCase::factory()->create(['type' => CaseType::Administrative]);
    expect(collect(StageRail::for($administrative))->pluck('key')->all())->toBe(['lawsuit', 'judgment', 'appeal', 'supreme', 'execution']);

    // At the top of the case page, as for criminal cases.
    $this->actingAs(userWithRole(Role::Editor))
        ->get(CourtCaseResource::getUrl('view', ['record' => $civil]))
        ->assertOk()
        ->assertSee(__('cases.rail.title'))
        ->assertSee(__('cases.rail.main_hearing'));
});
