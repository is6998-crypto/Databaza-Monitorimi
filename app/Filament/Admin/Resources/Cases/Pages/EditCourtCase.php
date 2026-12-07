<?php

namespace App\Filament\Admin\Resources\Cases\Pages;

use App\Enums\CaseCategory;
use App\Enums\CaseType;
use App\Filament\Admin\Concerns\AutosavesDraft;
use App\Filament\Admin\Resources\Cases\CourtCaseResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Validation\ValidationException;

class EditCourtCase extends EditRecord implements KnowsCaseCategory
{
    use AutosavesDraft;

    protected static string $resource = CourtCaseResource::class;

    /**
     * The kind of case is fixed once registered: the type can change only within it (e.g. between the
     * criminal departments), since each kind has its own details, parties and stages.
     */
    public function caseCategory(): ?CaseCategory
    {
        $type = $this->getRecord()->getAttribute('type');

        return $type instanceof CaseType ? $type->category() : null;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (array_key_exists('type', $data) && CaseType::fromValue($data['type'])?->category() !== $this->caseCategory()) {
            throw ValidationException::withMessages(['data.type' => __('cases.create.type_mismatch')]);
        }

        return $data;
    }

    protected function draftKey(): string
    {
        return 'case:edit:'.$this->getRecord()->getKey();
    }

    protected function fillForm(): void
    {
        $this->callHook('beforeFill');

        $draft = $this->restoreDraft();
        $data = $draft ?? $this->mutateFormDataBeforeFill($this->getRecord()->attributesToArray());

        $this->form->fill($data);

        $this->callHook('afterFill');
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->discardDraftAction(),
            ViewAction::make(),
            DeleteAction::make(),
            RestoreAction::make(),
            ForceDeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        $this->forgetDraft();
    }

    protected function getRedirectUrl(): string
    {
        return CourtCaseResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}
