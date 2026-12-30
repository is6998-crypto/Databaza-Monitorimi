<?php

namespace App\Http\Controllers\Monitor;

use App\Enums\CaseCategory;
use App\Enums\CasePriority;
use App\Enums\DelayCause;
use App\Enums\HearingType;
use App\Enums\Participant;
use App\Enums\PhoneUser;
use App\Enums\PostponementReason;
use App\Enums\Recording;
use App\Enums\Venue;
use App\Enums\WorkflowStatus;
use App\Filament\Admin\Resources\HearingReports\HearingReportResource;
use App\Filament\Admin\Resources\Hearings\HearingResource;
use App\Http\Controllers\Controller;
use App\Models\CaseParty;
use App\Models\CourtCase;
use App\Models\Hearing;
use App\Models\ScheduledHearing;
use App\Models\User;
use App\Services\WorkflowService;
use App\Support\HearingRules;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * Installable monitor app (PWA) for recording hearings on a phone, with offline drafts kept in
 * IndexedDB and synced here when the device is back online.
 */
class MonitorAppController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('create', Hearing::class);

        return view('monitor.app', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Everything the app needs to work offline: the monitor's cases (with party initials only),
     * answer options and recent submissions.
     */
    public function bootstrap(Request $request): JsonResponse
    {
        Gate::authorize('create', Hearing::class);

        /** @var User $user */
        $user = $request->user();
        $monitor = $user->monitor;

        // High-priority cases first, then (for a monitor) the cases assigned to them, then the most recently changed.
        $cases = CourtCase::query()
            ->visibleTo($user)
            ->orderByPriority()
            ->when($user->isMonitorOnly() && $monitor !== null, fn ($query) => $query->orderByRaw('CASE WHEN assigned_monitor_id = ? THEN 0 ELSE 1 END', [$monitor->id]))
            ->whereNotIn('status', [WorkflowStatus::Published->value])
            ->with(['court', 'judge', 'prosecutor', 'parties'])
            ->latest('updated_at')
            ->limit(200)
            ->get()
            ->map(fn (CourtCase $case): array => [
                'id' => $case->id,
                'label' => $case->display_label,
                'type' => $case->type->getLabel(),
                'category' => $case->type->category()->value,
                'court' => $case->court?->label(),
                // Only a high or low priority is shown; a normal case has none.
                'priority' => $case->priority === CasePriority::Normal ? null : $case->priority->value,
                'priority_label' => $case->priority === CasePriority::Normal ? null : $case->priority->getLabel(),
                'judge' => $case->judge?->name,
                'prosecutor' => $case->prosecutor?->name,
                'parties' => $case->parties->map(fn (CaseParty $party): array => [
                    'id' => $party->id,
                    // Only role + initials are stored on the device.
                    'label' => $party->role->getLabel().': '.$this->initials((string) $party->name),
                    // The accused in a criminal case, every party in the others.
                    'present_by_default' => $party->role->isDefendant() || ! $party->role->isCriminal(),
                ])->values()->all(),
            ])
            ->values();

        $recent = Hearing::query()
            ->where('created_by', $user->id)
            ->with(['case.court', 'report'])
            ->latest('id')
            ->limit(10)
            ->get()
            ->map(fn (Hearing $hearing): array => [
                'id' => $hearing->id,
                'client_uuid' => $hearing->client_uuid,
                'date' => $hearing->hearing_date->format('d.m.Y'),
                'case' => $hearing->case->display_label,
                'case_number' => $hearing->case->court_case_number ?: '#'.$hearing->case->id,
                'court' => $hearing->case->court?->label(),
                'status' => $hearing->status->value,
                'status_label' => $hearing->status->getLabel(),
                'url' => HearingResource::getUrl('view', ['record' => $hearing], panel: 'admin'),
                'report_url' => $this->reportUrl($hearing),
                'has_report' => $hearing->report !== null,
            ]);

        // The calendar for the next two weeks: hearings this person attends, and the ones in their courts nobody attends.
        $today = ScheduledHearing::today();
        $upcoming = ScheduledHearing::query()
            ->visibleTo($user)
            ->upcoming()
            ->whereDate('scheduled_on', '<=', $today->copy()->addDays(14)->toDateString())
            ->where(fn ($query) => $query->whereNull('monitor_id')->orWhere('monitor_id', $monitor?->id))
            ->with('case.court')
            ->chronological()
            ->limit(30)
            ->get()
            ->map(fn (ScheduledHearing $scheduled): array => [
                'id' => $scheduled->id,
                'case_id' => $scheduled->case_id,
                'date' => $scheduled->scheduled_on->toDateString(),
                'day' => $scheduled->scheduled_on->format('d'),
                'month' => mb_substr((string) $scheduled->scheduled_on->copy()->locale(app()->getLocale())->translatedFormat('M'), 0, 3),
                'time' => $scheduled->scheduled_time,
                'case' => $scheduled->case->display_label,
                // The list shows the number alone: the court already stands on the line under it.
                'case_number' => $scheduled->case->court_case_number ?: '#'.$scheduled->case->id,
                'court' => $scheduled->case->court?->label(),
                'courtroom' => $scheduled->courtroom,
                'mine' => $monitor !== null && $scheduled->monitor_id === $monitor->id,
                'today' => $scheduled->scheduled_on->isSameDay($today),
            ]);

        return response()->json([
            'user' => ['name' => $user->name, 'monitor_id' => $monitor?->id],
            'today' => Carbon::now((string) config('courtwatch.display_timezone'))->toDateString(),
            'csrf' => csrf_token(),
            'cases' => $cases,
            'recent' => $recent,
            'upcoming' => $upcoming,
            'options' => [
                'hearing_types' => collect(HearingType::cases())->reject(fn (HearingType $type): bool => $type->isRetired())->mapWithKeys(fn (HearingType $type): array => [$type->value => $type->getLabel()])->all(),
                'venues' => Venue::options(),
                'delay_causes' => DelayCause::options(),
                'postponement_reasons' => PostponementReason::options(),
                'phone_users' => PhoneUser::options(),
                'participants' => Participant::options(),
                'recordings' => Recording::options(),
            ],
            // The answers that depend on the kind of case; the lists above are every answer (older offline copies).
            'category_options' => collect(CaseCategory::cases())->mapWithKeys(fn (CaseCategory $category): array => [$category->value => [
                'hearing_types' => HearingType::optionsFor($category),
                'delay_causes' => DelayCause::optionsFor($category),
                'postponement_reasons' => PostponementReason::optionsFor($category),
                'phone_users' => PhoneUser::optionsFor($category),
                'participants' => Participant::optionsFor($category),
            ]])->all(),
            'generated_at' => now()->toIso8601String(),
        ]);
    }

    /**
     * Creates (or returns, if already synced) a hearing from an offline draft.
     */
    public function storeHearing(Request $request, WorkflowService $workflow): JsonResponse
    {
        Gate::authorize('create', Hearing::class);

        /** @var User $user */
        $user = $request->user();
        // The answers accepted depend on the kind of case (plaintiff and respondent instead of prosecutor and accused).
        $category = CourtCase::query()->find($request->integer('case_id'))?->type?->category();
        $data = $request->validate(HearingRules::rules($category));

        $existing = Hearing::query()->where('client_uuid', $data['client_uuid'])->first();

        if ($existing !== null) {
            abort_unless($existing->created_by === $user->id, 409);

            return $this->hearingResponse($existing, 200);
        }

        $case = CourtCase::query()->findOrFail($data['case_id']);
        Gate::authorize('view', $case);

        $hearing = DB::transaction(function () use ($data, $case, $user): Hearing {
            $hearing = new Hearing;
            $hearing->fill([
                ...HearingRules::attributes($data),
                'court_id' => $case->court_id,
                'judge_id' => $case->judge_id,
                'prosecutor_id' => $case->prosecutor_id,
                'monitor_id' => $user->monitor?->id,
            ]);
            $hearing->save();

            $partyIds = $case->parties()->whereIn('id', (array) ($data['present_party_ids'] ?? []))->pluck('id');
            $hearing->presentParties()->sync($partyIds);

            return $hearing;
        });

        if ((bool) ($data['submit'] ?? false)) {
            $workflow->submit($hearing, $user);
        }

        return $this->hearingResponse($hearing->fresh() ?? $hearing, 201);
    }

    private function hearingResponse(Hearing $hearing, int $status): JsonResponse
    {
        return response()->json([
            'id' => $hearing->id,
            'client_uuid' => $hearing->client_uuid,
            'status' => $hearing->status->value,
            'status_label' => $hearing->status->getLabel(),
            'url' => HearingResource::getUrl('view', ['record' => $hearing], panel: 'admin'),
            'report_url' => $this->reportUrl($hearing),
            'has_report' => $hearing->report !== null,
        ], $status);
    }

    /**
     * Where the monitor writes (or reads) the written report of this hearing, in the staff panel.
     */
    private function reportUrl(Hearing $hearing): string
    {
        return $hearing->report !== null
            ? HearingReportResource::getUrl('view', ['record' => $hearing->report], panel: 'admin')
            : HearingReportResource::getUrl('create', ['hearing' => $hearing->id], panel: 'admin');
    }

    private function initials(string $name): string
    {
        $letters = (string) preg_replace('/[^\p{L}\s]/u', '', $name);

        return collect(preg_split('/\s+/', trim($letters)) ?: [])
            ->filter()
            ->map(fn (string $part): string => Str::upper(Str::substr($part, 0, 1)).'.')
            ->implode(' ');
    }
}
