<?php

namespace App\Filament\Admin\Resources\Cases\Pages;

use App\Enums\CasePriority;
use App\Filament\Admin\Actions\CasePriorityAction;
use App\Filament\Admin\Actions\WorkflowActions;
use App\Filament\Admin\Resources\Cases\CourtCaseResource;
use App\Filament\Admin\Resources\Hearings\HearingResource;
use App\Filament\Admin\Resources\ScheduledHearings\ScheduledHearingResource;
use App\Models\CourtCase;
use App\Models\Hearing;
use App\Models\ScheduledHearing;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Gate;

/**
 * The case workspace: Overview · Parties & Charges · Stages timeline · Hearings ·
 * Measures & Sentences · Documents · History.
 */
class ViewCourtCase extends ViewRecord
{
    protected static string $resource = CourtCaseResource::class;

    public function hasCombinedRelationManagerTabsWithContent(): bool
    {
        return true;
    }

    public function getContentTabLabel(): ?string
    {
        return __('cases.tabs.overview');
    }

    public function getContentTabIcon(): Heroicon
    {
        return Heroicon::OutlinedInformationCircle;
    }

    public function getTitle(): string|Htmlable
    {
        /** @var CourtCase $case */
        $case = $this->getRecord();

        // The number alone: the court and the type stand under it.
        return $case->court_case_number ?: '#'.$case->id;
    }

    public function getSubheading(): ?string
    {
        /** @var CourtCase $case */
        $case = $this->getRecord();

        return collect([
            $case->court?->label(),
            $case->type->getLabel(),
            $case->status->getLabel(),
            $case->priority === CasePriority::High ? __('cases.priority.high_short') : null,
        ])->filter()->implode(' · ');
    }

    protected function getHeaderActions(): array
    {
        /** @var CourtCase $case */
        $case = $this->getRecord();

        // The everyday steps stay as buttons; the rest wait under "More", so the row fits one line on a laptop
        // and two on a phone.
        return [
            Action::make('addHearing')
                ->label(__('hearings.actions.add'))
                ->icon(Heroicon::OutlinedPlusCircle)
                ->url(HearingResource::getUrl('create', ['case' => $case->getKey()]))
                ->visible(fn (): bool => Gate::allows('create', Hearing::class) && Gate::allows('view', $case)),
            EditAction::make(),
            WorkflowActions::submit(),
            WorkflowActions::startReview(),
            WorkflowActions::approve(),
            WorkflowActions::returnForCorrection(),
            WorkflowActions::publish(),
            self::moreActions([
                Action::make('scheduleHearing')
                    ->label(__('calendar.actions.schedule'))
                    ->icon(Heroicon::OutlinedCalendar)
                    ->url(ScheduledHearingResource::getUrl('create', ['case' => $case->getKey()]))
                    ->visible(fn (): bool => Gate::allows('create', ScheduledHearing::class) && Gate::allows('view', $case)),
                CasePriorityAction::make(),
                WorkflowActions::changes(),
                WorkflowActions::unpublish(),
            ]),
        ];
    }

    /**
     * @param  list<Action>  $actions
     */
    public static function moreActions(array $actions): ActionGroup
    {
        return ActionGroup::make($actions)
            ->label(__('app.more_actions'))
            ->icon(Heroicon::ChevronDown)
            ->iconPosition(IconPosition::After)
            ->color('gray')
            ->button();
    }
}
