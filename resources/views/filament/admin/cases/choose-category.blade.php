{{--
    First step of registering a case (App\Filament\Admin\Resources\Cases\Pages\CreateCourtCase): which of the
    four kinds it is. Each card opens that kind's form.
    $choices: list of [category => App\Enums\CaseCategory, url => string, draft => ?string]
--}}
<nav class="cw-case-kinds" aria-label="{{ __('cases.create.choose_title') }}" data-case-categories>
    @foreach ($choices as $choice)
        @php($category = $choice['category'])
        <a href="{{ $choice['url'] }}" class="cw-case-kind" data-case-category="{{ $category->value }}">
            <span class="cw-case-kind-icon" aria-hidden="true"><x-filament::icon :icon="$category->getIcon()" class="size-7" /></span>
            <span class="cw-case-kind-label">{{ $category->getLabel() }}</span>
            <span class="cw-case-kind-text">{{ $category->getDescription() }}</span>
            @if ($choice['draft'])
                <span class="cw-case-kind-draft" data-case-category-draft>{{ __('cases.create.draft', ['time' => $choice['draft']]) }}</span>
            @endif
            <span class="cw-case-kind-go">
                {{ __('cases.create.open') }}
                <x-filament::icon icon="heroicon-m-arrow-right" class="size-4" />
            </span>
        </a>
    @endforeach
</nav>
