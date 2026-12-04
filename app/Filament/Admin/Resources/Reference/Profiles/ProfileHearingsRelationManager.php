<?php

namespace App\Filament\Admin\Resources\Reference\Profiles;

use App\Filament\Admin\Resources\Hearings\HearingResource;
use App\Filament\Admin\Support\CaseColumn;
use App\Models\CourtCase;
use App\Models\Hearing;
use App\Models\User;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/**
 * The hearings on a profile: held by a judge, attended by a prosecutor, or monitored by a monitor. Read-only; a
 * monitor sees only the hearings they may see.
 */
class ProfileHearingsRelationManager extends RelationManager
{
    protected static string $relationship = 'hearings';

    protected static string|\BackedEnum|null $icon = Heroicon::OutlinedCalendarDays;

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('hearings.plural');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return Gate::allows('viewAny', Hearing::class);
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

                $query->with('case.court');

                if ($user instanceof User && $user->isMonitorOnly()) {
                    $query->whereIn('hearings.id', Hearing::query()->visibleTo($user)->select('hearings.id'));
                }

                return $query;
            })
            ->defaultSort('hearing_date', 'desc')
            ->recordUrl(fn (Hearing $record): ?string => Gate::allows('view', $record) ? HearingResource::getUrl('view', ['record' => $record]) : null)
            ->columns([
                TextColumn::make('hearing_date')->label(__('hearings.fields.hearing_date'))->date()->sortable(),
                CaseColumn::make('case_id', fn (Model $record): ?CourtCase => $record instanceof Hearing ? $record->case : null),
                TextColumn::make('hearing_type')->label(__('hearings.fields.hearing_type'))->badge()->placeholder('—'),
                IconColumn::make('was_postponed')->label(__('hearings.fields.was_postponed_short'))->boolean()->trueColor('warning')->falseColor('success'),
                IconColumn::make('started_late')->label(__('hearings.fields.started_late_short'))->boolean()->trueColor('warning')->falseColor('success'),
                TextColumn::make('status')->label(__('cases.fields.status'))->badge(),
            ])
            ->emptyStateHeading(__('hearings.empty'));
    }
}
