<?php

namespace App\Filament\Admin\Resources\Cases\Pages;

use App\Enums\CaseCategory;
use App\Enums\CaseType;
use App\Filament\Admin\Concerns\AutosavesDraft;
use App\Filament\Admin\Resources\Cases\CourtCaseResource;
use App\Models\User;
use App\Services\FormDrafts;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;

/**
 * Registering a case starts with choosing which of the four kinds it is (criminal, civil, administrative,
 * commercial); the form for that kind opens at ?category=…. Each kind keeps its own autosaved draft.
 */
class CreateCourtCase extends CreateRecord implements KnowsCaseCategory
{
    use AutosavesDraft {
        autosaveDraft as protected autosaveDraftNow;
    }

    protected static string $resource = CourtCaseResource::class;

    #[Locked]
    public ?string $category = null;

    public function mount(): void
    {
        $this->category = CaseCategory::fromValue(request()->query('category'))?->value;

        parent::mount();
    }

    public function caseCategory(): ?CaseCategory
    {
        return CaseCategory::fromValue($this->category);
    }

    public static function urlFor(CaseCategory $category): string
    {
        return CourtCaseResource::getUrl('create', ['category' => $category->value]);
    }

    protected function draftKey(): string
    {
        return 'case:create:'.($this->category ?? 'none');
    }

    protected function fillForm(): void
    {
        $this->callHook('beforeFill');

        // The chooser has no form to restore into.
        $draft = $this->caseCategory() !== null ? $this->restoreDraft() : null;

        $draft !== null ? $this->form->fill($draft) : $this->form->fill();

        $this->callHook('afterFill');
    }

    public function getTitle(): string|Htmlable
    {
        $category = $this->caseCategory();

        return $category === null
            ? __('cases.create.choose_title')
            : __('cases.create.title', ['category' => mb_strtolower($category->getLabel())]);
    }

    public function getSubheading(): ?string
    {
        return $this->caseCategory() === null ? __('cases.create.choose_help') : null;
    }

    public function content(Schema $schema): Schema
    {
        if ($this->caseCategory() === null) {
            return $schema->components([
                View::make('filament.admin.cases.choose-category')->viewData(['choices' => $this->choices()]),
            ]);
        }

        return parent::content($schema);
    }

    /**
     * The four kinds of case, each with the link to its form and the time of its unsaved draft, if any.
     *
     * @return list<array{category: CaseCategory, url: string, draft: ?string}>
     */
    protected function choices(): array
    {
        $user = auth()->user();
        $timezone = (string) config('courtwatch.display_timezone');

        return array_map(fn (CaseCategory $category): array => [
            'category' => $category,
            'url' => static::urlFor($category),
            'draft' => $user instanceof User
                ? FormDrafts::find($user, 'case:create:'.$category->value)?->updated_at?->setTimezone($timezone)->format('d.m.Y H:i')
                : null,
        ], CaseCategory::cases());
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('changeCategory')
                ->label(__('cases.create.change'))
                ->icon(Heroicon::OutlinedArrowsRightLeft)
                ->color('gray')
                ->url(CourtCaseResource::getUrl('create'))
                ->visible(fn (): bool => $this->caseCategory() !== null),
            $this->discardDraftAction(),
        ];
    }

    /**
     * The type always belongs to the chosen kind of case; kinds with a single type get it without asking.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $category = $this->caseCategory();
        $type = CaseType::fromValue($data['type'] ?? null) ?? $category?->onlyType();

        if ($type === null || ($category !== null && $type->category() !== $category)) {
            throw ValidationException::withMessages(['data.type' => __('cases.create.type_mismatch')]);
        }

        $data['type'] = $type->value;

        return $data;
    }

    public function getFooter(): ?ViewContract
    {
        return $this->caseCategory() === null ? null : view('filament.admin.autosave', ['savedAt' => $this->draftSavedAt]);
    }

    public function autosaveDraft(): void
    {
        if ($this->caseCategory() !== null) {
            $this->autosaveDraftNow();
        }
    }

    protected function afterCreate(): void
    {
        $this->forgetDraft();
    }

    protected function getRedirectUrl(): string
    {
        return CourtCaseResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}
