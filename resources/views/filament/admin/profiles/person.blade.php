{{--
    Profile of a judge or a prosecutor (App\Filament\Admin\Resources\Reference\Profiles\ViewProfile).
    $kind: judge|prosecutor · $name · $role · $place · $stats (null when the viewer may not see statistics).
--}}
@php
    $comma = in_array(app()->getLocale(), ['sq', 'sr'], true);
    $pct = fn (?float $rate): string => $rate === null ? '<5' : str_replace('.', $comma ? ',' : '.', (string) $rate).' %';
    $num = fn (int|float|null $value, int $decimals = 0): string => $value === null ? '—' : number_format((float) $value, $decimals, $comma ? ',' : '.', $comma ? '.' : ',');
    $initials = collect(preg_split('/\s+/', trim($name)) ?: [])->filter()->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->take(2)->implode('');
    $s = $stats;
    $convictionRate = null;
    if ($s !== null) {
        foreach ($s['verdicts']['rows'] as $row) {
            if ($row['key'] === 'convicting') {
                $convictionRate = $row['rate'];
            }
        }
        if ($convictionRate === null && $s['verdicts']['total'] >= \App\Services\Profiles\ProfileStatistics::RATE_MINIMUM) {
            $convictionRate = 0.0;
        }
    }
@endphp

<div class="cw-profile" data-profile="{{ $kind }}">
    <header class="cw-profile-hero">
        <span class="cw-profile-avatar" aria-hidden="true">{{ $initials }}</span>
        <div class="cw-profile-who">
            <p class="cw-profile-role">{{ $role }}@if ($place) <span aria-hidden="true">·</span> {{ $place }}@endif</p>
            @if ($s !== null)
                <ul class="cw-profile-chips">
                    <li>{{ trans_choice('profiles.chips.cases', $s['headline']['cases'], ['count' => $s['headline']['cases']]) }}</li>
                    <li>{{ trans_choice('profiles.chips.hearings', $s['headline']['hearings'], ['count' => $s['headline']['hearings']]) }}</li>
                    @if ($s['headline']['first'])
                        <li>{{ __('profiles.chips.period', ['from' => $s['headline']['first'], 'until' => $s['headline']['last']]) }}</li>
                    @endif
                </ul>
            @endif
        </div>
    </header>

    @if ($s === null)
        <p class="cw-profile-note">{{ __('profiles.no_statistics') }}</p>
    @else
        <p class="cw-profile-note" data-profile-note>
            <x-filament::icon icon="heroicon-m-information-circle" class="size-5 shrink-0" />
            <span>{{ __('profiles.note', ['minimum' => \App\Services\Profiles\ProfileStatistics::RATE_MINIMUM]) }}</span>
        </p>

        <div class="cw-profile-tiles">
            <div class="cw-profile-tile"><span class="cw-profile-tile-value">{{ $num($s['headline']['cases']) }}</span><span class="cw-profile-tile-label">{{ __('profiles.tiles.cases') }}</span></div>
            <div class="cw-profile-tile"><span class="cw-profile-tile-value">{{ $num($s['headline']['hearings']) }}</span><span class="cw-profile-tile-label">{{ __('profiles.tiles.hearings') }}</span></div>
            <div class="cw-profile-tile is-accent" data-conviction-rate><span class="cw-profile-tile-value">{{ $pct($convictionRate) }}</span><span class="cw-profile-tile-label">{{ __('profiles.tiles.conviction_rate', ['count' => $s['verdicts']['total']]) }}</span></div>
            <div class="cw-profile-tile"><span class="cw-profile-tile-value">{{ $pct($s['conduct']['postponed_rate']) }}</span><span class="cw-profile-tile-label">{{ __('profiles.tiles.postponed', ['count' => $s['conduct']['total']]) }}</span></div>
        </div>

        <div class="cw-profile-grid">
            {{-- Outcome panels --}}
            @php
                $outcomePanels = $kind === 'judge'
                    ? ['verdicts' => __('dashboard.charts.verdicts'), 'indictments' => __('dashboard.charts.indictment_outcomes'), 'appeals' => __('profiles.panels.appeals')]
                    : ['indictments' => __('dashboard.charts.indictment_outcomes'), 'verdicts' => __('profiles.panels.verdicts_in_cases')];
            @endphp
            @foreach ($outcomePanels as $key => $title)
                <section class="cw-panel cw-profile-panel" data-profile-panel="{{ $key }}">
                    <header class="cw-panel-head">
                        <div>
                            <h3 class="cw-panel-title">{{ $title }} <span @class(['cw-count', 'is-zero' => $s[$key]['total'] === 0])>{{ $s[$key]['total'] }}</span></h3>
                            @if ($key === 'indictments' && $kind === 'prosecutor')
                                <p class="cw-panel-sub">{{ trans_choice('profiles.indictments_filed', $s['indictments_filed'], ['count' => $s['indictments_filed']]) }}</p>
                            @endif
                        </div>
                    </header>
                    @if ($s[$key]['rows'] === [])
                        <p class="cw-profile-empty">{{ __('profiles.none') }}</p>
                    @else
                        <ul class="cw-profile-bars">
                            @foreach ($s[$key]['rows'] as $row)
                                <li>
                                    <span class="cw-profile-bar-label">{{ $row['label'] }}</span>
                                    <span class="cw-profile-bar-track"><span class="cw-profile-bar-fill" style="width: {{ $row['rate'] ?? 0 }}%"></span></span>
                                    <span class="cw-profile-bar-value">{{ $row['count'] }} <small>{{ $pct($row['rate']) }}</small></span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endforeach

            {{-- Sentences --}}
            <section class="cw-panel cw-profile-panel" data-profile-panel="sentences">
                <header class="cw-panel-head"><h3 class="cw-panel-title">{{ $kind === 'judge' ? __('profiles.panels.sentences_imposed') : __('profiles.panels.sentences_compared') }}</h3></header>
                <table class="cw-profile-table">
                    <thead>
                        <tr>
                            <th></th>
                            @if ($kind === 'prosecutor')<th>{{ __('profiles.sentences.requested') }}</th>@endif
                            <th>{{ __('profiles.sentences.imposed') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach (['persons' => 0, 'prison' => 0, 'avg_prison' => 1, 'suspended' => 0, 'fines' => 0, 'avg_fine' => 0] as $field => $decimals)
                            <tr>
                                <th scope="row">{{ __('profiles.sentences.'.$field) }}</th>
                                @if ($kind === 'prosecutor')<td>{{ $field === 'avg_prison' || $field === 'avg_fine' ? ($s['requested'][$field] === null ? '<5' : $num($s['requested'][$field], $decimals)) : $num($s['requested'][$field]) }}</td>@endif
                                <td>{{ $field === 'avg_prison' || $field === 'avg_fine' ? ($s['sentences'][$field] === null ? '<5' : $num($s['sentences'][$field], $decimals)) : $num($s['sentences'][$field]) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>

            {{-- Hearings --}}
            <section class="cw-panel cw-profile-panel" data-profile-panel="conduct">
                <header class="cw-panel-head"><h3 class="cw-panel-title">{{ __('profiles.panels.conduct') }} <span @class(['cw-count', 'is-zero' => $s['conduct']['total'] === 0])>{{ $s['conduct']['total'] }}</span></h3></header>
                <ul class="cw-profile-bars">
                    @foreach (['postponed', 'late', 'public', 'recorded'] as $field)
                        <li>
                            <span class="cw-profile-bar-label">{{ __('profiles.conduct.'.$field) }}</span>
                            <span class="cw-profile-bar-track"><span class="cw-profile-bar-fill" style="width: {{ $s['conduct'][$field.'_rate'] ?? 0 }}%"></span></span>
                            <span class="cw-profile-bar-value">{{ $s['conduct'][$field] }} <small>{{ $pct($s['conduct'][$field.'_rate']) }}</small></span>
                        </li>
                    @endforeach
                    @if ($kind === 'prosecutor')
                        <li>
                            <span class="cw-profile-bar-label">{{ __('profiles.conduct.caused_postponed') }}</span>
                            <span class="cw-profile-bar-track"><span class="cw-profile-bar-fill" style="width: {{ $s['caused']['postponed_rate'] ?? 0 }}%"></span></span>
                            <span class="cw-profile-bar-value">{{ $s['caused']['postponed'] }} <small>{{ $pct($s['caused']['postponed_rate']) }}</small></span>
                        </li>
                        <li>
                            <span class="cw-profile-bar-label">{{ __('profiles.conduct.caused_late') }}</span>
                            <span class="cw-profile-bar-track"><span class="cw-profile-bar-fill" style="width: {{ $s['caused']['late_rate'] ?? 0 }}%"></span></span>
                            <span class="cw-profile-bar-value">{{ $s['caused']['late'] }} <small>{{ $pct($s['caused']['late_rate']) }}</small></span>
                        </li>
                    @endif
                </ul>
                @if ($s['conduct']['reasons'] !== [])
                    <p class="cw-profile-subhead">{{ __('dashboard.charts.postponement_reasons') }}</p>
                    <ul class="cw-profile-list">
                        @foreach (array_slice($s['conduct']['reasons'], 0, 5) as $reason)
                            <li><span>{{ $reason['label'] }}</span><strong>{{ $reason['count'] }}</strong></li>
                        @endforeach
                    </ul>
                @endif
            </section>

            {{-- Legal time limits --}}
            <section class="cw-panel cw-profile-panel" data-profile-panel="deadlines">
                <header class="cw-panel-head"><h3 class="cw-panel-title">{{ __('deadlines.plural') }}</h3></header>
                <div class="cw-profile-trio">
                    <div><strong>{{ $s['deadlines']['met'] }}</strong><span>{{ __('deadlines.status.met') }}</span></div>
                    <div><strong>{{ $s['deadlines']['late'] }}</strong><span>{{ __('deadlines.status.late') }}</span></div>
                    <div class="is-alert"><strong>{{ $s['deadlines']['overdue'] }}</strong><span>{{ __('deadlines.status.overdue') }}</span></div>
                </div>
                @if ($s['deadlines']['rows'] !== [])
                    <table class="cw-profile-table">
                        <thead><tr><th>{{ __('deadlines.fields.phase') }}</th><th>{{ __('deadlines.status.met') }}</th><th>{{ __('deadlines.status.late') }}</th><th>{{ __('deadlines.status.overdue') }}</th></tr></thead>
                        <tbody>
                            @foreach ($s['deadlines']['rows'] as $row)
                                <tr><th scope="row">{{ $row['label'] }}</th><td>{{ $row['met'] }}</td><td>{{ $row['late'] }}</td><td>{{ $row['overdue'] }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </section>

            {{-- Cases by type --}}
            <section class="cw-panel cw-profile-panel" data-profile-panel="types">
                <header class="cw-panel-head"><h3 class="cw-panel-title">{{ __('profiles.panels.by_type') }}</h3></header>
                @if ($s['by_type'] === [])
                    <p class="cw-profile-empty">{{ __('profiles.none') }}</p>
                @else
                    <ul class="cw-profile-list">
                        @foreach ($s['by_type'] as $label => $count)
                            <li><span>{{ $label }}</span><strong>{{ $count }}</strong></li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>

        {{-- The accused --}}
        <section class="cw-panel cw-profile-panel" data-profile-panel="accused">
            <header class="cw-panel-head">
                <div>
                    <h3 class="cw-panel-title">{{ __('profiles.panels.accused') }}</h3>
                    <p class="cw-panel-sub">{{ __('profiles.accused_note') }}</p>
                </div>
            </header>
            <div class="cw-profile-traits">
                @foreach (\App\Services\Profiles\ProfileStatistics::TRAITS as $trait)
                    <div class="cw-profile-trait" data-trait="{{ $trait }}">
                        <p class="cw-profile-subhead">{{ __('profiles.traits.'.$trait) }}</p>
                        @if ($s['accused'][$trait] === [])
                            <p class="cw-profile-empty">{{ __('profiles.none') }}</p>
                        @else
                            <table class="cw-profile-table">
                                <thead>
                                    <tr>
                                        <th></th>
                                        <th>{{ __('profiles.accused.accused') }}</th>
                                        <th>{{ __('profiles.accused.judged') }}</th>
                                        <th>{{ __('profiles.accused.convicted') }}</th>
                                        <th>{{ __('profiles.accused.acquitted') }}</th>
                                        <th>{{ __('profiles.accused.rate') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($s['accused'][$trait] as $row)
                                        <tr>
                                            <th scope="row">{{ $row['label'] }}</th>
                                            <td>{{ $row['accused'] }}</td>
                                            <td>{{ $row['judged'] }}</td>
                                            <td>{{ $row['convicted'] }}</td>
                                            <td>{{ $row['acquitted'] }}</td>
                                            <td><strong>{{ $pct($row['rate']) }}</strong></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</div>
