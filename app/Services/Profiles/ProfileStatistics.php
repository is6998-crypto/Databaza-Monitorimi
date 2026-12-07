<?php

namespace App\Services\Profiles;

use App\Enums\CaseType;
use App\Enums\CounselType;
use App\Enums\DeadlineRule;
use App\Enums\EconomicCondition;
use App\Enums\Gender;
use App\Enums\Instance;
use App\Enums\PartyRole;
use App\Enums\PostponementReason;
use App\Enums\ReportStatus;
use App\Enums\SentenceKind;
use App\Enums\StageOutcome;
use App\Enums\StageType;
use App\Enums\WorkflowStatus;
use App\Models\CourtCase;
use App\Models\Hearing;
use App\Models\HearingReport;
use App\Models\Reference\DefendantPosition;
use App\Models\Reference\EconomicStatus;
use App\Models\Reference\Judge;
use App\Models\Reference\Monitor;
use App\Models\Reference\Nationality;
use App\Models\Reference\Prosecutor;
use App\Models\ScheduledHearing;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * The numbers on the profile pages of judges, prosecutors and monitors.
 *
 * Judges and prosecutors: only approved and published cases and hearings count, as on the dashboard, and only the
 * ones the programme monitored. A rate based on fewer than RATE_MINIMUM cases is withheld (null): one or two
 * cases say nothing about a person. Monitors: their own activity, whatever its review status.
 */
class ProfileStatistics
{
    public const RATE_MINIMUM = 5;

    /** Traits of the accused the judgments are broken down by. */
    public const TRAITS = ['gender', 'nationality', 'economic_status', 'economic_condition', 'position', 'counsel'];

    // ------------------------------------------------------------------ judges

    /**
     * @return array<string, mixed>
     */
    public function judge(Judge $judge): array
    {
        $cases = fn (): Builder => $this->verifiedCases()->where('c.judge_id', $judge->id);
        $hearings = fn (): Builder => $this->verifiedHearings()->where('h.judge_id', $judge->id);

        return [
            'headline' => $this->headline($cases(), $hearings()),
            'by_type' => $this->byType($cases()),
            'verdicts' => $this->outcomes($cases(), StageType::JudgmentAnnounced),
            'indictments' => $this->outcomes($cases(), StageType::IndictmentDecision),
            'appeals' => $this->outcomes($cases(), StageType::AppealDecision),
            'sentences' => $this->sentences($cases(), SentenceKind::Imposed),
            'conduct' => $this->conduct($hearings()),
            'deadlines' => $this->deadlines($cases()),
            'accused' => $this->accused($cases()),
        ];
    }

    // ------------------------------------------------------------------ prosecutors

    /**
     * @return array<string, mixed>
     */
    public function prosecutor(Prosecutor $prosecutor): array
    {
        $cases = fn (): Builder => $this->verifiedCases()->where('c.prosecutor_id', $prosecutor->id);
        $hearings = fn (): Builder => $this->verifiedHearings()->where('h.prosecutor_id', $prosecutor->id);

        $filed = (int) $cases()->join('case_stages as s', 's.case_id', '=', 'c.id')->where('s.stage', StageType::IndictmentFiled->value)->count();
        $conduct = $this->conduct($hearings());

        $caused = $hearings()
            ->selectRaw("count(*) filter (where h.was_postponed and h.postponement_reasons @> '[\"prosecutor\"]'::jsonb) as postponed")
            ->selectRaw("count(*) filter (where h.started_late and h.delay_causes @> '[\"prosecutor\"]'::jsonb) as late")
            ->first();

        return [
            'headline' => $this->headline($cases(), $hearings()),
            'by_type' => $this->byType($cases()),
            'indictments_filed' => $filed,
            'indictments' => $this->outcomes($cases(), StageType::IndictmentDecision),
            'verdicts' => $this->outcomes($cases(), StageType::JudgmentAnnounced),
            'requested' => $this->sentences($cases(), SentenceKind::Requested),
            'sentences' => $this->sentences($cases(), SentenceKind::Imposed),
            'conduct' => $conduct,
            'caused' => [
                'postponed' => (int) ($caused->postponed ?? 0),
                'postponed_rate' => $this->rate((int) ($caused->postponed ?? 0), $conduct['total']),
                'late' => (int) ($caused->late ?? 0),
                'late_rate' => $this->rate((int) ($caused->late ?? 0), $conduct['total']),
            ],
            'deadlines' => $this->deadlines($cases()),
            'accused' => $this->accused($cases()),
        ];
    }

    // ------------------------------------------------------------------ monitors

    /**
     * @return array<string, mixed>
     */
    public function monitor(Monitor $monitor): array
    {
        $today = Carbon::parse(Carbon::now((string) config('courtwatch.display_timezone'))->toDateString());
        $hearings = fn () => Hearing::query()->where('monitor_id', $monitor->id);
        $userId = $monitor->user_id;

        $months = [];
        for ($i = 11; $i >= 0; $i--) {
            $months[$today->copy()->startOfMonth()->subMonthsNoOverflow($i)->format('Y-m')] = 0;
        }

        $perMonth = $hearings()
            ->whereDate('hearing_date', '>=', array_key_first($months).'-01')
            ->selectRaw("to_char(hearing_date, 'YYYY-MM') as month, count(*) as total")
            ->groupBy('month')
            ->pluck('total', 'month');

        foreach ($perMonth as $month => $total) {
            if (array_key_exists((string) $month, $months)) {
                $months[(string) $month] = (int) $total;
            }
        }

        $missing = $hearings()
            ->whereDoesntHave('report')
            ->whereDate('hearing_date', '<=', $today->copy()->subDays((int) config('courtwatch.coverage.report_after_days', 3))->toDateString())
            ->whereDate('hearing_date', '>=', $today->copy()->subDays((int) config('courtwatch.coverage.report_window_days', 90))->toDateString());

        $reports = HearingReport::query()
            ->where(fn ($query) => $query->where('created_by', $userId)->orWhereHas('hearing', fn ($hearing) => $hearing->where('monitor_id', $monitor->id)))
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $returnedHearings = $hearings()->where('status', WorkflowStatus::Returned->value)->count();
        $returnedCases = CourtCase::query()
            ->where('status', WorkflowStatus::Returned->value)
            ->where(fn ($query) => $query->where('assigned_monitor_id', $monitor->id)->orWhere('created_by', $userId))
            ->count();

        return [
            'courts' => $monitor->courts()->get()->map->label()->values()->all(),
            'cases' => CourtCase::query()->where('assigned_monitor_id', $monitor->id)->count(),
            'hearings' => $hearings()->count(),
            'hearings_this_month' => $months[$today->format('Y-m')] ?? 0,
            'per_month' => $months,
            'reports' => collect(ReportStatus::cases())->mapWithKeys(fn (ReportStatus $status): array => [$status->value => (int) ($reports[$status->value] ?? 0)])->all(),
            'missing_reports' => (clone $missing)->count(),
            'missing_list' => $missing->with('case.court')->orderBy('hearing_date')->limit(5)->get(),
            'returned' => $returnedHearings + $returnedCases + (int) ($reports[ReportStatus::Returned->value] ?? 0),
            'drafts' => $hearings()->where('status', WorkflowStatus::Draft->value)->count(),
            'upcoming' => ScheduledHearing::query()->upcoming()->where('monitor_id', $monitor->id)
                ->whereDate('scheduled_on', '<=', $today->copy()->addDays(30)->toDateString())
                ->with('case.court')->chronological()->limit(8)->get(),
        ];
    }

    // ------------------------------------------------------------------ building blocks

    private function verifiedCases(): Builder
    {
        return DB::table('cases as c')
            ->whereIn('c.status', WorkflowStatus::verifiedValues())
            ->whereNull('c.deleted_at');
    }

    private function verifiedHearings(): Builder
    {
        return DB::table('hearings as h')
            ->join('cases as c', 'c.id', '=', 'h.case_id')
            ->whereIn('c.status', WorkflowStatus::verifiedValues())
            ->whereNull('c.deleted_at')
            ->whereIn('h.status', WorkflowStatus::verifiedValues())
            ->whereNull('h.deleted_at');
    }

    /**
     * @return array{cases: int, hearings: int, first: string|null, last: string|null}
     */
    private function headline(Builder $cases, Builder $hearings): array
    {
        $span = (clone $hearings)->selectRaw('min(h.hearing_date) as first, max(h.hearing_date) as last')->first();
        $format = (string) config('courtwatch.date_format');

        return [
            'cases' => (int) $cases->count(),
            'hearings' => (int) $hearings->count(),
            'first' => isset($span->first) ? Carbon::parse((string) $span->first)->format($format) : null,
            'last' => isset($span->last) ? Carbon::parse((string) $span->last)->format($format) : null,
        ];
    }

    /**
     * @return array<string, int> case type label => count, largest first
     */
    private function byType(Builder $cases): array
    {
        return $cases->selectRaw('c.type as type, count(*) as total')->groupBy('type')->orderByDesc('total')->get()
            ->mapWithKeys(fn (object $row): array => [(CaseType::tryFrom((string) $row->type)?->getLabel() ?? (string) $row->type) => (int) $row->total])
            ->all();
    }

    /**
     * Outcomes of one stage in the cases, with the share of each.
     *
     * @return array{total: int, rows: list<array{key: string, label: string, count: int, rate: float|null}>}
     */
    private function outcomes(Builder $cases, StageType $stage): array
    {
        $counts = $cases->join('case_stages as s', 's.case_id', '=', 'c.id')
            ->where('s.stage', $stage->value)
            ->whereNotNull('s.outcome')
            ->selectRaw('s.outcome as outcome, count(*) as total')
            ->groupBy('outcome')
            ->pluck('total', 'outcome');

        $total = (int) $counts->sum();

        $rows = collect($stage->outcomes())
            ->map(fn (StageOutcome $outcome): array => [
                'key' => $outcome->value,
                'label' => $outcome->getLabel(),
                'count' => (int) ($counts[$outcome->value] ?? 0),
                'rate' => $this->rate((int) ($counts[$outcome->value] ?? 0), $total),
            ])
            ->filter(fn (array $row): bool => $row['count'] > 0)
            ->values()
            ->all();

        return ['total' => $total, 'rows' => $rows];
    }

    /**
     * First-instance sentences of one kind (requested by the prosecutor, or imposed by the court).
     *
     * @return array{persons: int, prison: int, avg_prison: float|null, suspended: int, fines: int, avg_fine: float|null}
     */
    private function sentences(Builder $cases, SentenceKind $kind): array
    {
        $row = $cases->join('sentences as sn', 'sn.case_id', '=', 'c.id')
            ->where('sn.kind', $kind->value)
            ->where('sn.instance', Instance::FirstInstance->value)
            ->selectRaw('count(distinct sn.case_party_id) as persons')
            ->selectRaw('count(*) filter (where sn.prison_months > 0) as prison')
            ->selectRaw('avg(sn.prison_months) filter (where sn.prison_months > 0) as avg_prison')
            ->selectRaw('count(*) filter (where sn.suspended_months > 0) as suspended')
            ->selectRaw('count(*) filter (where sn.fine_eur > 0) as fines')
            ->selectRaw('avg(sn.fine_eur) filter (where sn.fine_eur > 0) as avg_fine')
            ->first();

        $prison = (int) ($row->prison ?? 0);
        $fines = (int) ($row->fines ?? 0);

        return [
            'persons' => (int) ($row->persons ?? 0),
            'prison' => $prison,
            'avg_prison' => $prison >= self::RATE_MINIMUM && isset($row->avg_prison) ? round((float) $row->avg_prison, 1) : null,
            'suspended' => (int) ($row->suspended ?? 0),
            'fines' => $fines,
            'avg_fine' => $fines >= self::RATE_MINIMUM && isset($row->avg_fine) ? round((float) $row->avg_fine) : null,
        ];
    }

    /**
     * How the hearings ran: postponed, late, public, recorded, and the reasons for the postponements.
     *
     * @return array{total: int, postponed: int, postponed_rate: float|null, late: int, late_rate: float|null, public: int, public_rate: float|null, recorded: int, recorded_rate: float|null, reasons: list<array{label: string, count: int}>}
     */
    private function conduct(Builder $hearings): array
    {
        $row = (clone $hearings)
            ->selectRaw('count(*) as total')
            ->selectRaw('count(*) filter (where h.was_postponed) as postponed')
            ->selectRaw('count(*) filter (where h.started_late) as late')
            ->selectRaw('count(*) filter (where h.is_public) as public')
            ->selectRaw('count(*) filter (where h.is_public is not null) as public_known')
            ->selectRaw("count(*) filter (where h.recording is not null and h.recording <> 'none') as recorded")
            ->selectRaw('count(*) filter (where h.recording is not null) as recording_known')
            ->first();

        $reasons = $hearings
            ->where('h.was_postponed', true)
            ->crossJoin(DB::raw('jsonb_array_elements_text(h.postponement_reasons) as reason'))
            ->selectRaw('reason, count(*) as total')
            ->groupBy('reason')
            ->orderByDesc('total')
            ->get()
            ->map(fn (object $reason): array => [
                'label' => PostponementReason::tryFrom((string) $reason->reason)?->getLabel() ?? (string) $reason->reason,
                'count' => (int) $reason->total,
            ])
            ->all();

        $total = (int) ($row->total ?? 0);

        return [
            'total' => $total,
            'postponed' => (int) ($row->postponed ?? 0),
            'postponed_rate' => $this->rate((int) ($row->postponed ?? 0), $total),
            'late' => (int) ($row->late ?? 0),
            'late_rate' => $this->rate((int) ($row->late ?? 0), $total),
            'public' => (int) ($row->public ?? 0),
            'public_rate' => $this->rate((int) ($row->public ?? 0), (int) ($row->public_known ?? 0)),
            'recorded' => (int) ($row->recorded ?? 0),
            'recorded_rate' => $this->rate((int) ($row->recorded ?? 0), (int) ($row->recording_known ?? 0)),
            'reasons' => $reasons,
        ];
    }

    /**
     * Legal time limits of the cases: finished in time, finished late, and still open past the limit.
     *
     * @return array{met: int, late: int, overdue: int, running: int, rows: list<array{label: string, met: int, late: int, overdue: int}>}
     */
    private function deadlines(Builder $cases): array
    {
        $today = Carbon::now((string) config('courtwatch.display_timezone'))->toDateString();

        // The court's limits; a party's filing is not the judge's (or the prosecutor's) to keep.
        $rows = $cases->join('case_deadlines as d', 'd.case_id', '=', 'c.id')
            ->whereIn('d.rule', DeadlineRule::courtValues())
            ->selectRaw('d.rule as rule')
            ->selectRaw("count(*) filter (where d.state = 'met') as met")
            ->selectRaw("count(*) filter (where d.state = 'late') as late")
            ->selectRaw("count(*) filter (where d.state = 'open' and d.due_on < ?) as overdue", [$today])
            ->selectRaw("count(*) filter (where d.state = 'open' and d.due_on >= ?) as running", [$today])
            ->groupBy('rule')
            ->get()
            ->keyBy('rule');

        $list = collect(DeadlineRule::cases())
            ->filter(fn (DeadlineRule $rule): bool => $rows->has($rule->value) && ((int) $rows[$rule->value]->met + (int) $rows[$rule->value]->late + (int) $rows[$rule->value]->overdue) > 0)
            ->map(fn (DeadlineRule $rule): array => [
                'label' => $rule->getLabel(),
                'met' => (int) $rows[$rule->value]->met,
                'late' => (int) $rows[$rule->value]->late,
                'overdue' => (int) $rows[$rule->value]->overdue,
            ])
            ->values()
            ->all();

        return [
            'met' => (int) $rows->sum('met'),
            'late' => (int) $rows->sum('late'),
            'overdue' => (int) $rows->sum('overdue'),
            'running' => (int) $rows->sum('running'),
            'rows' => $list,
        ];
    }

    /**
     * The accused (natural persons) in the cases, by trait: how many, how many have a first-instance judgment, and
     * how many of those were convicted or acquitted. The judgment is the case's: in a case with several accused it
     * counts for each of them.
     *
     * @return array<string, list<array{label: string, accused: int, judged: int, convicted: int, acquitted: int, rate: float|null}>>
     */
    private function accused(Builder $cases): array
    {
        $columns = [
            'gender' => 'p.gender',
            'nationality' => 'p.nationality_id',
            'economic_status' => 'p.economic_status_id',
            'economic_condition' => 'p.economic_condition',
            'position' => 'p.defendant_position_id',
            'counsel' => 'p.counsel_type',
        ];

        $labels = [
            'gender' => fn ($value): ?string => Gender::tryFrom((string) $value)?->getLabel(),
            'nationality' => fn ($value): ?string => $this->referenceLabel(Nationality::class, $value),
            'economic_status' => fn ($value): ?string => $this->referenceLabel(EconomicStatus::class, $value),
            'economic_condition' => fn ($value): ?string => EconomicCondition::tryFrom((string) $value)?->getLabel(),
            'position' => fn ($value): ?string => $this->referenceLabel(DefendantPosition::class, $value),
            'counsel' => fn ($value): ?string => CounselType::tryFrom((string) $value)?->getLabel(),
        ];

        $result = [];

        foreach ($columns as $trait => $column) {
            $rows = (clone $cases)
                ->join('case_parties as p', 'p.case_id', '=', 'c.id')
                ->leftJoin('case_stages as j', fn ($join) => $join->on('j.case_id', '=', 'c.id')->where('j.stage', '=', StageType::JudgmentAnnounced->value))
                ->where('p.role', PartyRole::Accused->value)
                ->whereNull('p.deleted_at')
                ->selectRaw("{$column} as value")
                ->selectRaw('count(*) as accused')
                ->selectRaw('count(*) filter (where j.outcome is not null) as judged')
                ->selectRaw("count(*) filter (where j.outcome = 'convicting') as convicted")
                ->selectRaw("count(*) filter (where j.outcome = 'acquitting') as acquitted")
                ->groupBy('value')
                ->orderByDesc('accused')
                ->get();

            $result[$trait] = $rows->map(fn (object $row): array => [
                'label' => ($row->value === null ? null : $labels[$trait]($row->value)) ?? __('profiles.unknown'),
                'accused' => (int) $row->accused,
                'judged' => (int) $row->judged,
                'convicted' => (int) $row->convicted,
                'acquitted' => (int) $row->acquitted,
                'rate' => $this->rate((int) $row->convicted, (int) $row->judged),
            ])->values()->all();
        }

        return $result;
    }

    /**
     * @param  class-string<Nationality|EconomicStatus|DefendantPosition>  $model
     */
    private function referenceLabel(string $model, mixed $id): ?string
    {
        static $cache = [];

        $key = $model.':'.$id;

        return $cache[$key] ??= $model::query()->withTrashed()->find((int) $id)?->label();
    }

    /**
     * A percentage, or null when it rests on fewer than RATE_MINIMUM cases.
     */
    public function rate(int $part, int $total): ?float
    {
        return $total < self::RATE_MINIMUM ? null : round($part / $total * 100, 1);
    }
}
