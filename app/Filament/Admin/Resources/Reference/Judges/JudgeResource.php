<?php

namespace App\Filament\Admin\Resources\Reference\Judges;

use App\Filament\Admin\Resources\Reference\Judges\Pages\ManageJudges;
use App\Filament\Admin\Resources\Reference\Judges\Pages\ViewJudge;
use App\Filament\Admin\Resources\Reference\ReferenceResource;
use App\Models\Reference\Court;
use App\Models\Reference\Judge;
use App\Models\Reference\ReferenceModel;
use Filament\Forms\Components\Select;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Model;

class JudgeResource extends ReferenceResource
{
    protected static ?string $model = Judge::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static ?int $navigationSort = 6;

    protected static ?string $slug = 'reference/judges';

    public static function key(): string
    {
        return 'judges';
    }

    protected static function extraFormFields(): array
    {
        return [
            Select::make('court_id')->label(__('reference.fields.court'))->relationship('court', 'name_sq')->getOptionLabelFromRecordUsing(fn (ReferenceModel $record): string => $record->label())->searchable()->preload(),
        ];
    }

    protected static function extraColumns(): array
    {
        return [
            TextColumn::make('court.name_sq')->getStateUsing(fn ($record): ?string => $record->court?->label())->label(__('reference.fields.court'))->sortable()->toggleable(),
        ];
    }

    protected static function extraFilters(): array
    {
        return [
            SelectFilter::make('court_id')->label(__('reference.fields.court'))->relationship('court', 'name_sq')->getOptionLabelFromRecordUsing(fn (ReferenceModel $record): string => $record->label())->searchable()->preload(),
        ];
    }

    public static function csvColumns(): array
    {
        return [
            ...parent::csvColumns(),
            'court' => ['rules' => ['nullable', 'string'], 'resolve' => static::resolver(Court::class, ['code', 'name_sq', 'name_en']), 'attribute' => 'court_id'],
        ];
    }

    public static function profileUrl(Model $record): ?string
    {
        return static::canView($record) ? static::getUrl('view', ['record' => $record]) : null;
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageJudges::route('/'),
            'view' => ViewJudge::route('/{record}'),
        ];
    }
}
