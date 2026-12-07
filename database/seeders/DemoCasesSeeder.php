<?php

namespace Database\Seeders;

use App\Enums\AdministrativeDecision;
use App\Enums\AdministrativeRemedy;
use App\Enums\Appellant;
use App\Enums\CaseCategory;
use App\Enums\CasePriority;
use App\Enums\CaseType;
use App\Enums\ChargeStage;
use App\Enums\CivilLiability;
use App\Enums\CounselType;
use App\Enums\CourtLevel;
use App\Enums\DecisionForm;
use App\Enums\DecisionKind;
use App\Enums\DelayCause;
use App\Enums\Gender;
use App\Enums\HearingType;
use App\Enums\Instance;
use App\Enums\MeasureKind;
use App\Enums\Participant;
use App\Enums\PartyRole;
use App\Enums\PartyType;
use App\Enums\PhoneUser;
use App\Enums\PostponementReason;
use App\Enums\Recording;
use App\Enums\Representation;
use App\Enums\Role;
use App\Enums\SentenceKind;
use App\Enums\StageOutcome;
use App\Enums\StageType;
use App\Enums\TrialBench;
use App\Enums\Venue;
use App\Enums\WorkflowStatus;
use App\Filament\Admin\Resources\Cases\RelationManagers\StagesRelationManager;
use App\Models\AdministrativeCaseDetail;
use App\Models\CaseParty;
use App\Models\CaseStage;
use App\Models\Charge;
use App\Models\CivilCaseDetail;
use App\Models\CourtCase;
use App\Models\Hearing;
use App\Models\Measure;
use App\Models\Reference\Applicant;
use App\Models\Reference\Category;
use App\Models\Reference\Court;
use App\Models\Reference\CriminalOffence;
use App\Models\Reference\DefendantPosition;
use App\Models\Reference\Department;
use App\Models\Reference\DisputeType;
use App\Models\Reference\EconomicStatus;
use App\Models\Reference\Institution;
use App\Models\Reference\Judge;
use App\Models\Reference\Monitor;
use App\Models\Reference\Nationality;
use App\Models\Reference\ProsecutionOffice;
use App\Models\Reference\Prosecutor;
use App\Models\Reference\SecurityMeasureType;
use App\Models\ScheduledHearing;
use App\Models\Sentence;
use App\Models\User;
use App\Models\WorkflowTransition;
use Database\Faker\KosovoProvider;
use Faker\Factory as FakerFactory;
use Faker\Generator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * FAKE monitored cases for development and demos: parties, charges, a chronological stage
 * timeline, hearings, measures, sentences and review-workflow history. No real people.
 */
class DemoCasesSeeder extends Seeder
{
    private Generator $faker;

    private KosovoProvider $kosovo;

    private Carbon $today;

    /** @var Collection<int, Court> */
    private Collection $courts;

    /** @var Collection<int, Monitor> */
    private Collection $monitors;

    private ?User $editor = null;

    /** @var array<string, Collection<int, CriminalOffence>> */
    private array $offences = [];

    public function run(): void
    {
        if (CourtCase::query()->exists()) {
            return;
        }

        $this->faker = FakerFactory::create();
        $this->faker->seed(20261102);
        $this->kosovo = new KosovoProvider($this->faker);
        $this->today = Carbon::now((string) config('courtwatch.display_timezone'))->startOfDay();
        $this->courts = Court::query()->where('level', 'basic')->orderBy('id')->get();
        $this->monitors = Monitor::query()->with(['courts', 'user'])->get();
        $this->editor = User::query()->whereHas('roles', fn ($query) => $query->where('name', Role::Editor->value))->first();

        $corruption = Category::query()->where('name_en', 'Corruption')->value('id');
        $this->offences = [
            'corruption' => CriminalOffence::query()->where('category_id', $corruption)->get(),
            'other' => CriminalOffence::query()->where('category_id', '!=', $corruption)->get(),
        ];

        activity()->disableLogging();

        $count = (int) config('courtwatch.demo_cases', 200);

        for ($i = 0; $i < $count; $i++) {
            $this->seedCase($i);
        }

        $this->seedCalendar();

        activity()->enableLogging();
    }

    private function seedCase(int $index): void
    {
        $type = $this->pickType();
        $court = $this->pickCourt($type);
        $departmentId = $this->departmentFor($type);
        $general = $departmentId !== null && $departmentId === Department::query()->where('code', 'GEN')->value('id');
        $monitor = $this->monitorFor($court);
        $openedAt = Carbon::instance($this->faker->dateTimeBetween('-6 years', '-2 months'))->startOfDay();

        $case = new CourtCase;
        $case->fill([
            'type' => $type,
            'court_id' => $court->id,
            // Branches of the basic courts have the General Department only; the Commercial Court sits in chambers.
            'court_branch_id' => match (true) {
                $court->level === CourtLevel::Commercial => $court->branches()->orderBy('id')->value('id'),
                $general && $this->faker->boolean(25) => $court->branches()->inRandomOrder()->value('id'),
                default => null,
            },
            'department_id' => $departmentId,
            'judge_id' => Judge::query()->where('court_id', $court->id)->inRandomOrder()->value('id'),
            'assigned_monitor_id' => $monitor?->id,
            'court_case_number' => $this->kosovo->courtCaseNumber($type->isCriminal() ? 'PKR' : ($type === CaseType::Administrative ? 'A' : ($type === CaseType::Economic ? 'C.EK' : 'C')), (int) $openedAt->format('Y')),
        ]);

        if ($type->isCriminal()) {
            $office = $this->prosecutionOfficeFor($type, $court);
            $case->fill([
                'prosecution_office_id' => $office?->id,
                'prosecutor_id' => $office ? Prosecutor::query()->where('prosecution_office_id', $office->id)->inRandomOrder()->value('id') : null,
                'indictment_number' => $this->kosovo->indictmentNumber((int) $openedAt->format('Y')),
                'police_case_number' => $this->faker->boolean(70) ? $this->kosovo->policeCaseNumber((int) $openedAt->format('Y')) : null,
                // Facts that decide the legal time limits (left unanswered on some cases, as in real use).
                'in_detention' => $this->faker->randomElement([true, false, false, false, null]),
                'trial_bench' => $this->faker->randomElement($type === CaseType::CriminalGeneral
                    ? [TrialBench::SingleJudge, TrialBench::SingleJudge, TrialBench::Panel, null]
                    : [TrialBench::Panel, TrialBench::Panel, TrialBench::SingleJudge, null]),
                'is_complex' => $this->faker->boolean(10),
                'investigation_extended' => $this->faker->boolean(10),
            ]);
        }

        // About one case in eight is a priority for the team, a few are set aside.
        $priority = $this->faker->randomElement([...array_fill(0, 2, CasePriority::High), CasePriority::Low, ...array_fill(0, 13, CasePriority::Normal)]);
        $case->priority = $priority;
        $case->priority_note = match ($priority) {
            CasePriority::High => $this->faker->randomElement(['Interes i lartë publik.', 'I akuzuari në paraburgim, afatet janë të shkurtra.', 'Rast i korrupsionit të nivelit të lartë.', 'Seancat shtyhen vazhdimisht.']),
            CasePriority::Low => $this->faker->randomElement(['Monitorohet vetëm shqiptimi i aktgjykimit.', 'Procedura është pezulluar.']),
            default => null,
        };

        $status = $this->pickStatus();
        $case->status = $status;
        $case->created_by = $monitor?->user_id;
        $case->created_at = $openedAt->copy()->setTime(9, 0);
        $case->updated_at = $this->today->copy()->subDays($this->faker->numberBetween(0, 60));
        $case->save();

        $accused = $this->seedParties($case, $type);
        $timeline = $type->isCriminal() ? $this->seedCriminalStages($case, $openedAt) : $this->seedOtherDetails($case, $type, $openedAt);

        if ($type->isCriminal()) {
            $this->seedCharges($case, $accused, $type, $timeline);
            $this->seedMeasures($case, $accused, $type, $timeline);
            $this->seedSentences($case, $accused, $timeline);
        }

        $this->seedHearings($case, $monitor, $timeline, $status, $accused);
        $this->seedWorkflow($case, $status, $monitor);
    }

    /**
     * The hearing calendar: the coming weeks for about a third of the open cases, a few with nobody attending yet,
     * and a few days that passed without a monitored hearing.
     */
    private function seedCalendar(): void
    {
        $cases = CourtCase::query()
            ->whereNotIn('status', [WorkflowStatus::Published->value])
            ->inRandomOrder($this->faker->numberBetween(1, 1000))
            ->get();

        foreach ($cases as $case) {
            if (! $this->faker->boolean(35)) {
                continue;
            }

            $day = $this->today->copy()->addDays($this->faker->numberBetween(-10, 35));

            // Courts sit on working days.
            while ($day->isWeekend()) {
                $day->addDay();
            }

            $scheduled = new ScheduledHearing([
                'case_id' => $case->id,
                'scheduled_on' => $day->toDateString(),
                'scheduled_time' => $this->faker->randomElement(['08:30', '09:00', '09:30', '10:00', '10:30', '11:00', '13:00', '14:00', null]),
                'courtroom' => $this->faker->boolean(60) ? (string) $this->faker->numberBetween(1, 24) : null,
                'monitor_id' => $this->faker->boolean(80) ? $case->assigned_monitor_id : null,
            ]);
            $scheduled->created_by = $this->editor?->id;
            $scheduled->save();
        }
    }

    private function pickType(): CaseType
    {
        return $this->faker->randomElement([
            ...array_fill(0, 35, CaseType::CriminalCorruption),
            ...array_fill(0, 20, CaseType::CriminalGeneral),
            ...array_fill(0, 18, CaseType::CriminalSerious),
            ...array_fill(0, 9, CaseType::CriminalSpecial),
            ...array_fill(0, 9, CaseType::Civil),
            ...array_fill(0, 6, CaseType::Administrative),
            ...array_fill(0, 3, CaseType::Economic),
        ]);
    }

    private function pickCourt(CaseType $type): Court
    {
        // Administrative and commercial matters have their own courts; only Prishtina has the Special Department.
        $code = match ($type) {
            CaseType::Administrative => 'GJAD',
            CaseType::Economic => 'GJK',
            CaseType::CriminalSpecial => 'GJTH-PR',
            default => null,
        };

        if ($code !== null && ($court = Court::query()->where('code', $code)->first()) !== null) {
            return $court;
        }

        // Prishtina handles the largest share of monitored cases.
        return $this->faker->boolean(35) ? $this->courts->firstOrFail(fn (Court $court): bool => $court->code === 'GJTH-PR') : $this->courts->random();
    }

    private function monitorFor(Court $court): ?Monitor
    {
        if ($this->monitors->isEmpty()) {
            return null;
        }

        $matching = $this->monitors->filter(fn (Monitor $monitor): bool => $monitor->courts->contains('id', $court->id));

        return $matching->isNotEmpty() ? $matching->random() : $this->monitors->random();
    }

    private function departmentFor(CaseType $type): ?int
    {
        $code = match ($type) {
            CaseType::CriminalCorruption, CaseType::CriminalSerious => 'SER',
            CaseType::CriminalSpecial => 'SPE',
            // The Administrative Court and the Commercial Court have no departments.
            CaseType::Administrative, CaseType::Economic => null,
            default => 'GEN',
        };

        if ($code === null) {
            return null;
        }

        return Department::query()->where('code', $code)->value('id');
    }

    private function prosecutionOfficeFor(CaseType $type, Court $court): ?ProsecutionOffice
    {
        if ($type === CaseType::CriminalSpecial || ($type === CaseType::CriminalCorruption && $this->faker->boolean(30))) {
            return ProsecutionOffice::query()->where('level', 'special')->first();
        }

        return ProsecutionOffice::query()->where('level', 'basic')->where('city', $court->city)->first()
            ?? ProsecutionOffice::query()->where('level', 'basic')->inRandomOrder()->first();
    }

    private function pickStatus(): WorkflowStatus
    {
        return $this->faker->randomElement([
            ...array_fill(0, 66, WorkflowStatus::Approved),
            ...array_fill(0, 12, WorkflowStatus::Published),
            ...array_fill(0, 8, WorkflowStatus::Submitted),
            ...array_fill(0, 4, WorkflowStatus::InReview),
            ...array_fill(0, 6, WorkflowStatus::Draft),
            ...array_fill(0, 4, WorkflowStatus::Returned),
        ]);
    }

    /**
     * @return Collection<int, CaseParty>
     */
    private function seedParties(CourtCase $case, CaseType $type): Collection
    {
        $accused = collect();
        $nationalities = Nationality::query()->pluck('id', 'name_en');
        $albanian = $nationalities['Albanian'] ?? null;

        if ($type->isCriminal()) {
            foreach (range(1, $this->faker->numberBetween(1, 3)) as $n) {
                $gender = $this->faker->boolean(88) ? Gender::Male : Gender::Female;
                $accused->push($case->parties()->create([
                    'role' => PartyRole::Accused,
                    'name' => $this->kosovo->kosovoName($gender->value),
                    'gender' => $gender,
                    'nationality_id' => $this->faker->boolean(85) ? $albanian : $nationalities->random(),
                    'economic_status_id' => EconomicStatus::query()->inRandomOrder()->value('id'),
                    'defendant_position_id' => $type === CaseType::CriminalCorruption
                        ? DefendantPosition::query()->whereNotIn('name_en', ['Private individual'])->inRandomOrder()->value('id')
                        : DefendantPosition::query()->where('name_en', 'Private individual')->value('id'),
                    'counsel_type' => $this->faker->randomElement([CounselType::Retained, CounselType::Retained, CounselType::ExOfficio, CounselType::None]),
                    'counsel_at_police' => $this->faker->boolean(55),
                ]));
            }

            if ($type === CaseType::CriminalCorruption && $this->faker->boolean(15)) {
                $accused->push($case->parties()->create([
                    'role' => PartyRole::LegalEntity,
                    'name' => $this->kosovo->kosovoCompany(),
                    'gender' => Gender::LegalPerson,
                    'counsel_type' => CounselType::Retained,
                ]));
            }

            if ($this->faker->boolean(45)) {
                $gender = $this->faker->randomElement([Gender::Male, Gender::Female]);
                $case->parties()->create([
                    'role' => PartyRole::InjuredParty,
                    'name' => $this->kosovo->kosovoName($gender->value),
                    'gender' => $gender,
                    'nationality_id' => $albanian,
                ]);
            }

            return $accused;
        }

        // Civil, commercial and administrative parties: a type and a representation each; commercial parties are
        // mostly companies, the respondent in an administrative case is an institution on the case form.
        $parties = collect();
        $category = $type->category();
        $party = function (PartyRole $role, PartyType $partyType) use ($case, $albanian, $parties): void {
            $gender = $partyType->isPerson() ? $this->faker->randomElement([Gender::Male, Gender::Male, Gender::Female]) : null;
            $parties->push($case->parties()->create([
                'role' => $role,
                'party_type' => $partyType,
                'name' => $gender !== null ? $this->kosovo->kosovoName($gender->value) : $this->kosovo->kosovoCompany(),
                'gender' => $gender,
                'nationality_id' => $gender !== null ? $albanian : null,
                'representation' => $this->faker->randomElement([[Representation::Lawyer->value], [Representation::Lawyer->value], [Representation::Self->value], [Representation::Authorised->value], [Representation::Self->value, Representation::Lawyer->value]]),
            ]));
        };
        $pickType = fn (PartyRole $role): PartyType => $category === CaseCategory::Commercial
            ? $this->faker->randomElement([PartyType::LegalPerson, PartyType::LegalPerson, PartyType::LegalPerson, PartyType::NaturalPerson])
            : $this->faker->randomElement(array_merge(array_fill(0, 4, PartyType::NaturalPerson), array_values(array_filter(PartyType::forRole($role, $category), fn (PartyType $type): bool => $type !== PartyType::Other))));

        foreach (range(1, $this->faker->boolean(20) ? 2 : 1) as $n) {
            $party(PartyRole::Plaintiff, $pickType(PartyRole::Plaintiff));
        }

        if ($category === CaseCategory::Administrative) {
            if ($this->faker->boolean(25)) {
                $party(PartyRole::Requester, $this->faker->randomElement(PartyType::forRole(PartyRole::Requester, $category)));
            }
        } else {
            $party(PartyRole::Respondent, $pickType(PartyRole::Respondent));
        }

        return $parties;
    }

    /**
     * A chronological timeline of stages for a civil, commercial or administrative case that stops before today.
     *
     * @param  list<array{0: StageType, 1: int, 2: int, 3?: array<string, mixed>, 4?: int}>  $steps  [stage, min days, max days, extra values, chance in %]
     * @return array<string, Carbon>
     */
    private function seedStageTimeline(CourtCase $case, Carbon $start, array $steps): array
    {
        $timeline = [];
        $cursor = $start->copy();

        foreach ($steps as $step) {
            [$stage, $min, $max] = $step;

            // A stage that follows another (an appeal decision follows the appeal) is skipped when none of those happened.
            if (! $this->faker->boolean($step[4] ?? 100) || ($stage->predecessors() !== [] && array_intersect(array_map(fn (StageType $before): string => $before->value, $stage->predecessors()), array_keys($timeline)) === [])) {
                continue;
            }

            $date = $cursor->copy()->addDays($this->faker->numberBetween($min, $max));

            if ($date->gt($this->today)) {
                break;
            }

            $cursor = $date;
            $timeline[$stage->value] = $date;
            CaseStage::query()->create(['case_id' => $case->id, 'stage' => $stage, 'date' => $date->toDateString(), ...($step[3] ?? [])]);
        }

        return $timeline;
    }

    /**
     * Builds a chronological stage timeline that stops before today.
     *
     * @return array<string, Carbon> stage value => date
     */
    private function seedCriminalStages(CourtCase $case, Carbon $start): array
    {
        $timeline = [];
        $cursor = $start->copy();

        $add = function (StageType $stage, int $minDays, int $maxDays, array $extra = []) use (&$cursor, &$timeline, $case): bool {
            $date = $cursor->copy()->addDays($this->faker->numberBetween($minDays, $maxDays));

            if ($date->gt($this->today)) {
                return false;
            }

            $cursor = $date;
            $timeline[$stage->value] = $date;
            CaseStage::query()->create(['case_id' => $case->id, 'stage' => $stage, 'date' => $date->toDateString(), ...$extra]);

            return true;
        };

        $add(StageType::CriminalReportFiled, 0, 0, ['applicant_id' => Applicant::query()->inRandomOrder()->value('id')]);
        $direct = $this->faker->boolean(15);

        if (! $direct) {
            if (! $add(StageType::InvestigationOpened, 10, 90)) {
                return $timeline;
            }

            if ($this->faker->boolean(10)) {
                $add(StageType::InvestigationSuspended, 30, 200);

                return $timeline;
            }

            if (! $add(StageType::InvestigationClosed, 60, 420)) {
                return $timeline;
            }
        }

        if (! $add(StageType::IndictmentDrafted, 3, 30, ['prosecutor_id' => $case->prosecutor_id])) {
            return $timeline;
        }

        if (! $add(StageType::IndictmentFiled, 1, 15, ['is_direct_indictment' => $direct])) {
            return $timeline;
        }

        if (! $add(StageType::InitialHearing, 20, 150)) {
            return $timeline;
        }

        if ($this->faker->boolean(12)) {
            $add(StageType::PleaAgreement, 0, 20, ['outcome' => StageOutcome::Accepted]);
            $add(StageType::JudgmentAnnounced, 0, 10, ['outcome' => StageOutcome::Convicting]);
            $add(StageType::JudgmentDrafted, 10, 45, ['outcome' => StageOutcome::Convicting]);

            return $timeline;
        }

        if (! $add(StageType::SecondHearing, 20, 90)) {
            return $timeline;
        }

        $decision = $this->faker->randomElement([StageOutcome::Approved, StageOutcome::Approved, StageOutcome::Approved, StageOutcome::Approved, StageOutcome::Rejected, StageOutcome::Dismissed]);

        if (! $add(StageType::IndictmentDecision, 5, 40, ['outcome' => $decision])) {
            return $timeline;
        }

        if ($decision !== StageOutcome::Approved) {
            return $timeline;
        }

        if (! $add(StageType::MainHearing, 30, 220)) {
            return $timeline;
        }

        $verdict = $this->faker->randomElement([StageOutcome::Convicting, StageOutcome::Convicting, StageOutcome::Convicting, StageOutcome::Acquitting, StageOutcome::Acquitting, StageOutcome::Rejecting, StageOutcome::Mixed]);

        if (! $add(StageType::MainHearingConcluded, 45, 420)) {
            return $timeline;
        }

        if (! $add(StageType::JudgmentAnnounced, 0, 6, ['outcome' => $verdict])) {
            return $timeline;
        }

        $add(StageType::JudgmentDrafted, 10, 90, ['outcome' => $verdict]);

        if ($this->faker->boolean(55)) {
            $appellant = $verdict === StageOutcome::Convicting ? $this->faker->randomElement([Appellant::Defence, Appellant::Defence, Appellant::BothParties]) : Appellant::Prosecutor;

            if ($add(StageType::AppealFiled, 8, 30, ['appellant' => $appellant])) {
                $add(StageType::AppealDecision, 60, 360, ['outcome' => $this->faker->randomElement([StageOutcome::Confirmed, StageOutcome::Confirmed, StageOutcome::Modified, StageOutcome::Annulled, StageOutcome::ReturnedForRetrial])]);

                if ($this->faker->boolean(12) && $add(StageType::ProtectionOfLegalityRequested, 20, 90, ['appellant' => Appellant::Defence])) {
                    $add(StageType::SupremeCourtDecision, 60, 240, ['outcome' => $this->faker->randomElement([StageOutcome::Rejected, StageOutcome::Rejected, StageOutcome::PartiallyApproved, StageOutcome::Approved])]);
                }
            }
        }

        if (in_array($verdict, [StageOutcome::Convicting, StageOutcome::Mixed], true) && $this->faker->boolean(50)) {
            $add(StageType::JudgmentExecuted, 30, 200);
        }

        return $timeline;
    }

    /**
     * The details and stages of a civil, commercial or administrative case.
     *
     * @return array<string, Carbon>
     */
    private function seedOtherDetails(CourtCase $case, CaseType $type, Carbon $start): array
    {
        $category = $type->category();
        $pick = fn (array $values): mixed => $this->faker->randomElement($values);

        if ($category === CaseCategory::Administrative) {
            $silent = $this->faker->boolean(15);
            $firstDecision = $start->copy()->subDays($this->faker->numberBetween(60, 300));
            AdministrativeCaseDetail::query()->create([
                'case_id' => $case->id,
                'institution_id' => Institution::query()->inRandomOrder()->value('id'),
                'first_instance_decision' => $silent ? AdministrativeDecision::NoDecision : $pick([AdministrativeDecision::Rejected, AdministrativeDecision::Rejected, AdministrativeDecision::PartiallyApproved]),
                'first_instance_decision_date' => $silent ? null : $firstDecision->toDateString(),
                'decision_reasoned' => $silent ? null : $this->faker->boolean(60),
                'decision_received_date' => $silent ? null : $firstDecision->copy()->addDays($this->faker->numberBetween(3, 40))->toDateString(),
                'legal_remedy' => $pick([AdministrativeRemedy::Appeal, AdministrativeRemedy::Appeal, AdministrativeRemedy::Objection]),
                'legal_remedy_date' => $firstDecision->copy()->addDays($this->faker->numberBetween(41, 55))->toDateString(),
                'second_instance_outcome' => $pick([AdministrativeDecision::Rejected, AdministrativeDecision::Rejected, AdministrativeDecision::NoDecision, AdministrativeDecision::Annulled]),
                'second_instance_decision_date' => $start->copy()->subDays($this->faker->numberBetween(5, 40))->toDateString(),
            ]);

            $outcome = $pick([StageOutcome::Approved, StageOutcome::Rejected, StageOutcome::Rejected, StageOutcome::PartiallyApproved]);
            $timeline = $this->seedStageTimeline($case, $start, [
                [StageType::AdminLawsuitFiled, 0, 0],
                [StageType::AdminLawsuitAdmitted, 3, 30],
                [StageType::AdminJudgmentAnnounced, 90, 500, ['outcome' => $outcome, 'decision_kinds' => [$pick([DecisionKind::OnMerits->value, DecisionKind::OnMerits->value, DecisionKind::Reinstatement->value, DecisionKind::Damages->value])]]],
                [StageType::AdminJudgmentDrafted, 5, 25],
                [StageType::AdminJudgmentReceived, 2, 12],
                [StageType::AdminAppealFiled, 5, 20, ['appellant' => $outcome === StageOutcome::Approved ? Appellant::Respondent : Appellant::Plaintiff], 35],
                [StageType::AdminAppealDecision, 90, 400, ['outcome' => $pick([StageOutcome::Rejected, StageOutcome::Rejected, StageOutcome::ApprovedAndModified, StageOutcome::ReturnedForRetrial])]],
                [StageType::AdminJudgmentExecuted, 30, 200, [], 40],
            ]);
        } else {
            CivilCaseDetail::query()->create([
                'case_id' => $case->id,
                'dispute_type_id' => DisputeType::hearingCategory(DisputeType::query(), $category)->inRandomOrder()->value('id'),
                'liability' => $pick([CivilLiability::Contractual, CivilLiability::Contractual, CivilLiability::NonContractual, CivilLiability::Other]),
                'claim_value_eur' => $this->faker->numberBetween(500, $category === CaseCategory::Commercial ? 900000 : 250000),
                'legal_aid' => $this->faker->boolean(15),
                'mediation_attempted' => $this->faker->boolean(20),
            ]);

            $outcome = $pick([StageOutcome::Approved, StageOutcome::Rejected, StageOutcome::PartiallyApproved, StageOutcome::PartiallyApproved, StageOutcome::Settled, StageOutcome::Withdrawn]);
            [$secondCourt, $secondChamber] = StagesRelationManager::secondInstance($category);
            $timeline = $this->seedStageTimeline($case, $start, [
                [StageType::CivilLawsuitFiled, 0, 0],
                [StageType::CivilPreparatoryHearing, 30, 150, [], 80],
                [StageType::CivilMainHearing, 20, 200],
                [StageType::CivilDecisionAnnounced, 0, 10, [
                    'outcome' => $outcome,
                    'decision_form' => in_array($outcome, [StageOutcome::Settled, StageOutcome::Withdrawn], true) ? DecisionForm::Ruling : DecisionForm::Judgment,
                    'decision_kinds' => $this->faker->boolean(25) ? [$pick([DecisionKind::Partial->value, DecisionKind::OnAdmission->value, DecisionKind::Absence->value, DecisionKind::FailureToRespond->value])] : null,
                ]],
                [StageType::CivilJudgmentDrafted, 3, 20],
                [StageType::CivilJudgmentSent, 2, 20],
                [StageType::CivilAppealFiled, 5, 20, ['appellant' => $outcome === StageOutcome::Approved ? Appellant::Respondent : $pick([Appellant::Plaintiff, Appellant::Plaintiff, Appellant::BothParties])], in_array($outcome, [StageOutcome::Settled, StageOutcome::Withdrawn], true) ? 0 : 40],
                [StageType::CivilAppealForwarded, 2, 20],
                [StageType::CivilAppealDecision, 120, 500, ['outcome' => $pick([StageOutcome::Rejected, StageOutcome::Rejected, StageOutcome::ApprovedAndModified, StageOutcome::ReturnedForRetrial, StageOutcome::Dismissed]), 'court_id' => $secondCourt, 'court_branch_id' => $secondChamber]],
                [StageType::CivilAppealDecisionDelivered, 10, 60],
                [StageType::CivilRevisionFiled, 10, 35, ['appellant' => $pick([Appellant::Plaintiff, Appellant::Respondent])], 15],
                [StageType::CivilRevisionDecision, 90, 300, ['outcome' => $pick([StageOutcome::Rejected, StageOutcome::Rejected, StageOutcome::Annulled, StageOutcome::Modified])]],
                [StageType::CivilJudgmentEnforced, 30, 200, [], 35],
            ]);
        }

        $decided = $timeline[StageType::CivilDecisionAnnounced->value] ?? $timeline[StageType::AdminJudgmentAnnounced->value] ?? null;

        return ['filed' => $start->copy(), 'decided' => $decided ?? $this->today->copy(), ...$timeline];
    }

    /**
     * @param  Collection<int, CaseParty>  $accused
     * @param  array<string, Carbon>  $timeline
     */
    private function seedCharges(CourtCase $case, Collection $accused, CaseType $type, array $timeline): void
    {
        $pool = $type === CaseType::CriminalCorruption ? $this->offences['corruption'] : $this->offences['other'];

        if ($pool->isEmpty()) {
            $pool = $this->offences['corruption']->merge($this->offences['other']);
        }

        foreach ($accused as $party) {
            $offences = $pool->random(min($pool->count(), $this->faker->numberBetween(1, 2)));

            foreach ($offences as $offence) {
                Charge::query()->create(['case_id' => $case->id, 'case_party_id' => $party->id, 'criminal_offence_id' => $offence->id, 'stage' => ChargeStage::CriminalReport]);

                if (isset($timeline[StageType::IndictmentFiled->value])) {
                    Charge::query()->create(['case_id' => $case->id, 'case_party_id' => $party->id, 'criminal_offence_id' => $offence->id, 'stage' => ChargeStage::Indictment]);
                }

                if (isset($timeline[StageType::JudgmentAnnounced->value])) {
                    Charge::query()->create(['case_id' => $case->id, 'case_party_id' => $party->id, 'criminal_offence_id' => $offence->id, 'stage' => ChargeStage::Judgment]);
                }
            }
        }
    }

    /**
     * @param  Collection<int, CaseParty>  $accused
     * @param  array<string, Carbon>  $timeline
     */
    private function seedMeasures(CourtCase $case, Collection $accused, CaseType $type, array $timeline): void
    {
        $start = $timeline[StageType::CriminalReportFiled->value] ?? $this->today;
        $person = $accused->first(fn (CaseParty $party): bool => $party->role === PartyRole::Accused);

        if ($person !== null && $this->faker->boolean(40)) {
            $requested = $start->copy()->addDays($this->faker->numberBetween(1, 40))->min($this->today);
            Measure::query()->create([
                'case_id' => $case->id,
                'case_party_id' => $person->id,
                'kind' => MeasureKind::SecurityMeasure,
                'security_measure_type_id' => SecurityMeasureType::query()->inRandomOrder()->value('id'),
                'requested' => true,
                'requested_on' => $requested->toDateString(),
                'granted' => $this->faker->boolean(65),
                'decided_on' => $requested->copy()->addDays($this->faker->numberBetween(0, 3))->min($this->today)->toDateString(),
            ]);
        }

        if (in_array($type, [CaseType::CriminalCorruption, CaseType::CriminalSpecial, CaseType::CriminalSerious], true)) {
            foreach ([[MeasureKind::Seizure, 35, 60], [MeasureKind::Confiscation, 22, 45]] as [$kind, $chance, $grantChance]) {
                if (! $this->faker->boolean($chance)) {
                    continue;
                }

                $requested = $start->copy()->addDays($this->faker->numberBetween(10, 300))->min($this->today);
                $decided = $this->faker->boolean(80);

                Measure::query()->create([
                    'case_id' => $case->id,
                    'case_party_id' => $accused->random()->id,
                    'kind' => $kind,
                    'requested' => true,
                    'requested_on' => $requested->toDateString(),
                    'granted' => $decided ? $this->faker->boolean($grantChance) : null,
                    'decided_on' => $decided ? $requested->copy()->addDays($this->faker->numberBetween(5, 120))->min($this->today)->toDateString() : null,
                    'amount_eur' => $this->faker->numberBetween(2000, 900000),
                    'description' => $this->faker->randomElement(['Vetura (demo)', 'Llogari bankare (demo)', 'Pronë e paluajtshme (demo)', 'Para të gatshme (demo)']),
                ]);
            }
        }
    }

    /**
     * @param  Collection<int, CaseParty>  $accused
     * @param  array<string, Carbon>  $timeline
     */
    private function seedSentences(CourtCase $case, Collection $accused, array $timeline): void
    {
        $judgment = CaseStage::query()->where('case_id', $case->id)->where('stage', StageType::JudgmentAnnounced->value)->first();

        if ($judgment === null || ! in_array($judgment->outcome, [StageOutcome::Convicting, StageOutcome::Mixed], true)) {
            return;
        }

        foreach ($accused as $party) {
            $requestedPrison = $this->faker->randomElement([0, 6, 12, 24, 36, 48, 60, 84]);
            $imposedPrison = (int) round($requestedPrison * $this->faker->randomFloat(2, 0.3, 1.0));
            $suspended = $imposedPrison === 0 ? $this->faker->randomElement([6, 12, 18, 24]) : 0;

            Sentence::query()->create([
                'case_id' => $case->id,
                'case_party_id' => $party->id,
                'kind' => SentenceKind::Requested,
                'instance' => Instance::FirstInstance,
                'prison_months' => $requestedPrison,
                'fine_eur' => $this->faker->randomElement([0, 1000, 2500, 5000, 10000]),
            ]);

            Sentence::query()->create([
                'case_id' => $case->id,
                'case_party_id' => $party->id,
                'kind' => SentenceKind::Imposed,
                'instance' => Instance::FirstInstance,
                'prison_months' => $imposedPrison,
                'suspended_months' => $suspended,
                'fine_eur' => $this->faker->randomElement([0, 500, 1000, 2000, 5000]),
                'supplementary_punishment' => $this->faker->boolean(25) ? 'Ndalim i ushtrimit të funksionit publik (demo)' : null,
            ]);
        }
    }

    /**
     * @param  array<string, Carbon>  $timeline
     * @param  Collection<int, CaseParty>  $accused
     */
    private function seedHearings(CourtCase $case, ?Monitor $monitor, array $timeline, WorkflowStatus $caseStatus, Collection $accused): void
    {
        $from = $timeline[StageType::IndictmentFiled->value] ?? $timeline['filed'] ?? null;

        if ($from === null) {
            return;
        }

        $until = $timeline[StageType::JudgmentAnnounced->value] ?? $timeline['decided'] ?? $this->today;
        $until = $until->copy()->min($this->today->copy()->subDay());

        if ($until->lte($from)) {
            return;
        }

        $category = $case->type->category();
        $criminal = $category === CaseCategory::Criminal;

        // Some courts postpone more often — makes the analytics meaningful.
        $postponeRate = 22 + ($case->court_id % 4) * 8;
        $lateRate = 18 + ($case->court_id % 3) * 9;
        $count = $this->faker->numberBetween(2, 7);

        for ($n = 0; $n < $count; $n++) {
            $date = Carbon::instance($this->faker->dateTimeBetween($from, $until))->startOfDay();
            $late = $this->faker->boolean($lateRate);
            $postponed = $this->faker->boolean($postponeRate);
            $interpretation = $this->faker->boolean(12);
            $phone = $this->faker->boolean(15);

            $hearing = new Hearing;
            $hearing->fill([
                'case_id' => $case->id,
                'monitor_id' => $monitor?->id,
                'hearing_date' => $date->toDateString(),
                'hearing_type' => $criminal
                    ? $this->faker->randomElement([HearingType::Initial, HearingType::Second, HearingType::MainTrial, HearingType::MainTrial, HearingType::MainTrial, HearingType::ClosingArguments])
                    : $this->faker->randomElement($category === CaseCategory::Administrative
                        ? [HearingType::FirstReview, HearingType::FirstReview, HearingType::FurtherReview, HearingType::JudgmentAnnouncement]
                        : [HearingType::Preparatory, HearingType::MainHearing, HearingType::MainHearing, HearingType::MainHearing, HearingType::DecisionAnnouncement]),
                'court_id' => $case->court_id,
                'judge_id' => $case->judge_id,
                'prosecutor_id' => $criminal ? $case->prosecutor_id : null,
                'venue' => $this->faker->boolean(85) ? Venue::Courtroom : Venue::Office,
                'is_public' => $this->faker->boolean(88),
                'started_late' => $late,
                'delay_minutes' => $late ? $this->faker->numberBetween(16, 95) : null,
                'delay_causes' => ! $late ? null : array_values(array_unique(array_map(fn (DelayCause $cause): string => $cause->value, $this->faker->randomElements($criminal
                    ? [DelayCause::Panel, DelayCause::Panel, DelayCause::Prosecutor, DelayCause::Defence, DelayCause::Other, DelayCause::Accused, DelayCause::Witness]
                    : [DelayCause::Court, DelayCause::Court, DelayCause::Plaintiff, DelayCause::Respondent, DelayCause::Representative, DelayCause::Other], $this->faker->numberBetween(1, 2))))),
                'was_postponed' => $postponed,
                'postponement_reasons' => ! $postponed ? null : array_values(array_unique($this->faker->randomElements($criminal ? [
                    PostponementReason::Accused->value, PostponementReason::DefenceLawyer->value, PostponementReason::DefenceLawyer->value,
                    PostponementReason::Prosecutor->value, PostponementReason::Judge->value, PostponementReason::InjuredParty->value,
                    PostponementReason::Expert->value, PostponementReason::Other->value,
                ] : [
                    PostponementReason::Respondent->value, PostponementReason::Representative->value, PostponementReason::Representative->value,
                    PostponementReason::Plaintiff->value, PostponementReason::Judge->value, PostponementReason::Expert->value, PostponementReason::Other->value,
                ], $this->faker->numberBetween(1, 2)))),
                'phone_used' => $phone,
                'phone_users' => $phone ? $this->faker->randomElements(PhoneUser::valuesFor($category), $this->faker->numberBetween(1, 2)) : null,
                'security_adequate' => $this->faker->boolean(90),
                'recording' => $this->faker->randomElement([Recording::None, Recording::None, Recording::Audio, Recording::Audio, Recording::AudioVideo]),
                'interpretation_needed' => $interpretation,
                'interpretation_provided' => $interpretation ? $this->faker->boolean(80) : null,
                'participants' => array_values(array_unique($criminal ? [
                    Participant::Judge->value, Participant::Prosecutor->value,
                    ...$this->faker->randomElements([Participant::DefenceLawyer->value, Participant::Accused->value, Participant::Witness->value, Participant::Public->value, Participant::InjuredParty->value], $this->faker->numberBetween(1, 4)),
                ] : [
                    Participant::Judge->value, Participant::Plaintiff->value,
                    ...$this->faker->randomElements([Participant::Respondent->value, Participant::PlaintiffRepresentative->value, Participant::RespondentRepresentative->value, Participant::Witness->value, Participant::Expert->value, Participant::Public->value], $this->faker->numberBetween(1, 4)),
                ])),
            ]);

            $hearing->status = match (true) {
                $caseStatus === WorkflowStatus::Published => WorkflowStatus::Published,
                $caseStatus->isVerified() => $this->faker->boolean(92) ? WorkflowStatus::Approved : WorkflowStatus::Submitted,
                default => $caseStatus,
            };
            $hearing->created_by = $monitor?->user_id;
            $hearing->submitted_at = $hearing->status !== WorkflowStatus::Draft ? $date->copy()->addDays(1) : null;
            $hearing->approved_at = $hearing->status->isVerified() ? $date->copy()->addDays(5) : null;
            $hearing->approved_by = $hearing->status->isVerified() ? $this->editor?->id : null;
            $hearing->created_at = $date->copy()->setTime(15, 0);
            $hearing->updated_at = $date->copy()->addDays(5)->min($this->today);
            $hearing->save();

            if ($accused->isNotEmpty()) {
                $hearing->presentParties()->sync($accused->random($this->faker->numberBetween(1, $accused->count()))->pluck('id'));
            }
        }
    }

    private function seedWorkflow(CourtCase $case, WorkflowStatus $status, ?Monitor $monitor): void
    {
        $submittedAt = $case->created_at?->copy()->addDays(3);

        if ($status === WorkflowStatus::Draft) {
            return;
        }

        WorkflowTransition::query()->create([
            'subject_type' => $case->getMorphClass(),
            'subject_id' => $case->id,
            'from_status' => WorkflowStatus::Draft,
            'to_status' => WorkflowStatus::Submitted,
            'user_id' => $monitor?->user_id,
            'created_at' => $submittedAt,
        ]);
        $case->submitted_at = $submittedAt;

        if ($status === WorkflowStatus::Returned) {
            $case->return_comment = 'Ju lutem plotësoni datën e ngritjes së aktakuzës dhe kontrolloni palët. (demo)';
            $case->returned_at = $submittedAt?->copy()->addDays(2);
            WorkflowTransition::query()->create([
                'subject_type' => $case->getMorphClass(),
                'subject_id' => $case->id,
                'from_status' => WorkflowStatus::Submitted,
                'to_status' => WorkflowStatus::Returned,
                'user_id' => $this->editor?->id,
                'comment' => $case->return_comment,
                'created_at' => $case->returned_at,
            ]);
        }

        if ($status->isVerified()) {
            $case->approved_at = $submittedAt?->copy()->addDays(4);
            $case->approved_by = $this->editor?->id;
            WorkflowTransition::query()->create([
                'subject_type' => $case->getMorphClass(),
                'subject_id' => $case->id,
                'from_status' => WorkflowStatus::Submitted,
                'to_status' => WorkflowStatus::Approved,
                'user_id' => $this->editor?->id,
                'snapshot' => $case->workflowSnapshot(),
                'created_at' => $case->approved_at,
            ]);
        }

        if ($status === WorkflowStatus::Published) {
            $case->published_at = $case->approved_at?->copy()->addDays(10);
            WorkflowTransition::query()->create([
                'subject_type' => $case->getMorphClass(),
                'subject_id' => $case->id,
                'from_status' => WorkflowStatus::Approved,
                'to_status' => WorkflowStatus::Published,
                'user_id' => $this->editor?->id,
                'created_at' => $case->published_at,
            ]);
        }

        $case->saveQuietly();
    }
}
