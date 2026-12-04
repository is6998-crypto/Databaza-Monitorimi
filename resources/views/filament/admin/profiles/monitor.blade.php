{{--
    Profile of a monitor (App\Filament\Admin\Resources\Reference\Monitors\Pages\ViewMonitor): their workload.
    $name · $code · $stats
--}}
@php
    use App\Enums\ReportStatus;
    use App\Filament\Admin\Resources\HearingReports\HearingReportResource;
    use App\Filament\Admin\Resources\Hearings\HearingResource;
    use App\Filament\Admin\Resources\ScheduledHearings\ScheduledHearingResource;
    use Illuminate\Support\Facades\Gate;

    $s = $stats;
    $initials = collect(preg_split('/\s+/', trim($name)) ?: [])->filter()->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->take(2)->implode('');
    $peak = max(1, max($s['per_month']));
    $written = array_sum($s['reports']);
    $date = (string) config('courtwatch.date_format');
@endphp

<div class="cw-profile" data-profile="monitor">
    <header class="cw-profile-hero">
        <span class="cw-profile-avatar" aria-hidden="true">{{ $initials }}</span>
        <div class="cw-profile-who">
            <p class="cw-profile-role">{{ __('profiles.roles.monitor') }}@if ($code) <span aria-hidden="true">·</span> {{ $code }}@endif</p>
            <ul class="cw-profile-chips">
                @forelse ($s['courts'] as $court)
                    <li>{{ $court }}</li>
                @empty
                    <li>{{ __('profiles.no_courts') }}</li>
                @endforelse
            </ul>
        </div>
    </header>

    <div class="cw-profile-tiles">
        <div class="cw-profile-tile"><span class="cw-profile-tile-value">{{ $s['cases'] }}</span><span class="cw-profile-tile-label">{{ __('profiles.monitor.cases') }}</span></div>
        <div class="cw-profile-tile"><span class="cw-profile-tile-value">{{ $s['hearings'] }}</span><span class="cw-profile-tile-label">{{ __('profiles.monitor.hearings') }}</span></div>
        <div class="cw-profile-tile"><span class="cw-profile-tile-value">{{ $s['hearings_this_month'] }}</span><span class="cw-profile-tile-label">{{ __('profiles.monitor.this_month') }}</span></div>
        <div class="cw-profile-tile"><span class="cw-profile-tile-value">{{ $written }}</span><span class="cw-profile-tile-label">{{ __('profiles.monitor.reports') }}</span></div>
        <div @class(['cw-profile-tile', 'is-accent' => $s['missing_reports'] > 0]) data-missing-reports><span class="cw-profile-tile-value">{{ $s['missing_reports'] }}</span><span class="cw-profile-tile-label">{{ __('profiles.monitor.missing') }}</span></div>
        <div @class(['cw-profile-tile', 'is-accent' => $s['returned'] > 0])><span class="cw-profile-tile-value">{{ $s['returned'] }}</span><span class="cw-profile-tile-label">{{ __('profiles.monitor.returned') }}</span></div>
    </div>

    <div class="cw-profile-grid">
        <section class="cw-panel cw-profile-panel is-wide" data-profile-panel="months">
            <header class="cw-panel-head"><h3 class="cw-panel-title">{{ __('profiles.monitor.per_month') }}</h3></header>
            <div class="cw-profile-months" role="img" aria-label="{{ __('profiles.monitor.per_month') }}">
                @foreach ($s['per_month'] as $month => $count)
                    <div class="cw-profile-month">
                        <span class="cw-profile-month-count">{{ $count ?: '' }}</span>
                        <span class="cw-profile-month-bar" style="height: {{ max(4, round($count / $peak * 100)) }}%"></span>
                        <span class="cw-profile-month-label">{{ \Illuminate\Support\Carbon::parse($month.'-01')->locale(app()->getLocale())->translatedFormat('M') }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="cw-panel cw-profile-panel" data-profile-panel="reports">
            <header class="cw-panel-head"><h3 class="cw-panel-title">{{ __('reports.plural') }} <span @class(['cw-count', 'is-zero' => $written === 0])>{{ $written }}</span></h3></header>
            <ul class="cw-profile-list">
                @foreach (ReportStatus::cases() as $status)
                    <li><span>{{ $status->getLabel() }}</span><strong>{{ $s['reports'][$status->value] }}</strong></li>
                @endforeach
                <li><span>{{ __('profiles.monitor.drafts') }}</span><strong>{{ $s['drafts'] }}</strong></li>
            </ul>
        </section>

        <section class="cw-panel cw-profile-panel" data-profile-panel="missing">
            <header class="cw-panel-head">
                <div>
                    <h3 class="cw-panel-title">{{ __('profiles.monitor.missing') }} <span @class(['cw-count', 'is-zero' => $s['missing_reports'] === 0])>{{ $s['missing_reports'] }}</span></h3>
                    <p class="cw-panel-sub">{{ __('profiles.monitor.missing_help') }}</p>
                </div>
            </header>
            @if ($s['missing_list']->isEmpty())
                <p class="cw-profile-empty">{{ __('coverage.clear') }}</p>
            @else
                <ul class="cw-profile-list">
                    @foreach ($s['missing_list'] as $hearing)
                        <li>
                            <span>{{ $hearing->hearing_date->format($date) }} · {{ $hearing->case->court_case_number ?: '#'.$hearing->case_id }}</span>
                            @if (Gate::allows('create', \App\Models\HearingReport::class))
                                <a href="{{ HearingReportResource::getUrl('create', ['hearing' => $hearing->id]) }}" class="cw-link-arrow">{{ __('reports.actions.write_for_hearing') }}</a>
                            @elseif (Gate::allows('view', $hearing))
                                <a href="{{ HearingResource::getUrl('view', ['record' => $hearing]) }}" class="cw-link-arrow">{{ __('cases.actions.open') }}</a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="cw-panel cw-profile-panel" data-profile-panel="upcoming">
            <header class="cw-panel-head"><h3 class="cw-panel-title">{{ __('profiles.monitor.upcoming') }} <span @class(['cw-count', 'is-zero' => $s['upcoming']->isEmpty()])>{{ $s['upcoming']->count() }}</span></h3></header>
            @if ($s['upcoming']->isEmpty())
                <p class="cw-profile-empty">{{ __('calendar.widget.empty') }}</p>
            @else
                <ul class="cw-profile-list">
                    @foreach ($s['upcoming'] as $scheduled)
                        <li>
                            <span>{{ $scheduled->whenLabel() }} · {{ $scheduled->case->court_case_number ?: '#'.$scheduled->case_id }}</span>
                            @if (Gate::allows('update', $scheduled))
                                <a href="{{ ScheduledHearingResource::getUrl('edit', ['record' => $scheduled]) }}" class="cw-link-arrow">{{ __('cases.actions.open') }}</a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</div>
