<?php

namespace App\Filament\Admin\Resources\Reference\Profiles;

use App\Enums\CasePriority;
use App\Enums\CaseType;
use App\Enums\WorkflowStatus;
use App\Filament\Admin\Resources\Cases\CourtCaseResource;
use App\Filament\Admin\Support\CaseColumn;
use App\Models\CourtCase;
use App\Models\User;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/**
 * The cases on a profile: those a judge presides over, a prosecutor is in charge of, or a monitor is assigned to.
 * Read-only; a monitor sees only the cases of their courts.
 */
class ProfileCasesRelationManager extends RelationManager
{
    protected static string $relationship = 'cases';

    protected static string|\BackedEnum|null $icon = Heroicon::OutlinedFolder;

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('cases.plural');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return Gate::allows('viewAny', CourtCase::class);
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query): Builder {
                $user = auth()->user();

                $query->with('court');

                if ($user instanceof User && $user->isMonitorOnly()) {
                    $query->whereIn('cases.id', CourtCase::query()->visibleTo($user)->select('cases.id'));
                }

                return $query;
            })
            ->defaultSort('updated_at', 'desc')
            ->recordUrl(fn (CourtCase $record): ?string => Gate::allows('view', $record) ? CourtCaseResource::getUrl('view', ['record' => $record]) : null)
            ->columns([
                CaseColumn::make('id', fn (Model $record): ?CourtCase => $record instanceof CourtCase ? $record : null),
                TextColumn::make('type')->label(__('cases.fields.type'))->badge(),
                TextColumn::make('priority')->label(__('cases.fields.priority'))
                    ->state(fn (CourtCase $record): ?CasePriority => $record->priority === CasePriority::Normal ? null : $record->priority)
                    ->badge(),
                TextColumn::make('status')->label(__('cases.fields.status'))->badge(),
                TextColumn::make('updated_at')->label(__('cases.fields.updated_at'))->date()->sortable(),
            ])
            ->filters([
                SelectFilter::make('type')->label(__('cases.fields.type'))->options(CaseType::options()),
                SelectFilter::make('status')->label(__('cases.fields.status'))->options(WorkflowStatus::options()),
            ])
            ->emptyStateHeading(__('profiles.no_cases'));
    }
}
