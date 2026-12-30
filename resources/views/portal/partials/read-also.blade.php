{{-- Beside the text of a content page (methodology, about, data protection, open data): the other pages and the case
     search. On a wide screen the text alone left the right half of the page empty. --}}
@php
    $links = collect([
        'portal.methodology' => 'methodology',
        'portal.about' => 'about',
        'portal.data-protection' => 'data_protection',
        'portal.open-data' => 'open_data',
        'portal.publications' => 'publications',
    ])->except($current);
@endphp
<aside @class([$class ?? '']) aria-labelledby="read-also-title">
    <div class="card portal-card p-6 lg:sticky lg:top-24">
        <h2 id="read-also-title" class="flex items-center gap-3 text-base font-bold text-navy-900 before:h-5 before:w-1 before:shrink-0 before:rounded-full before:bg-gold-400 before:content-['']">{{ __('portal.read_also') }}</h2>
        <ul class="mt-3 divide-y divide-navy-900/10">
            @foreach ($links as $route => $label)
                <li>
                    <a href="{{ route($route) }}" class="group flex min-h-12 items-center justify-between gap-3 rounded text-[15px] font-semibold text-navy-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold-500">
                        <span class="decoration-gold-400 decoration-2 underline-offset-4 group-hover:underline">{{ __('portal.nav.'.$label) }}</span>
                        <svg class="size-4 shrink-0 text-slate-400 transition-transform duration-150 group-hover:translate-x-0.5 group-hover:text-navy-900" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 6 6 6-6 6"/></svg>
                    </a>
                </li>
            @endforeach
        </ul>
        <a href="{{ route('portal.cases') }}" class="portal-btn-primary mt-5 w-full justify-center">
            {{ __('portal.home.cta_cases') }}
            <svg class="portal-arrow" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6"/></svg>
        </a>
    </div>
</aside>
