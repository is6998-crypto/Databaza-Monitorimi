{{-- The cover is a band on a phone: at full height, three empty navy blocks filled the screen. --}}
<article class="card portal-card portal-card-link group flex flex-col overflow-hidden">
    <div class="relative flex h-28 items-end sm:h-40 md:h-56 overflow-hidden bg-navy-900 p-5" data-visual role="img" aria-label="{{ $publication->type->getLabel() }}">
        @include('portal.partials.frame-mark', ['class' => 'absolute -top-12 -right-8 size-32 text-white/[.07] sm:-top-10 sm:size-44 transition-transform duration-500 ease-out group-hover:scale-[1.03]'])
        <span class="absolute inset-x-0 bottom-0 h-1 bg-gold-400"></span>
        <span class="relative text-[15px] font-bold text-gold-400" aria-hidden="true">{{ $publication->type->getLabel() }}</span>
    </div>
    <div class="flex flex-1 flex-col p-5 sm:p-6">
        <p class="portal-meta">{{ $publication->published_on?->format('d.m.Y') }}</p>
        <h3 class="mt-2 text-lg leading-snug font-bold text-navy-900">
            <a href="{{ route('portal.publications.show', ['slug' => $publication->slug]) }}" class="portal-stretched decoration-gold-400 decoration-2 underline-offset-4 group-hover:underline">{{ $publication->title() }}</a>
        </h3>
        <p class="mt-2 line-clamp-3 flex-1 text-[15px] leading-relaxed text-slate-700">{{ $publication->summary() }}</p>
    </div>
</article>
