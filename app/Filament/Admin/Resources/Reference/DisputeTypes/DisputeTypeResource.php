<?php

namespace App\Filament\Admin\Resources\Reference\DisputeTypes;

use App\Filament\Admin\Resources\Reference\DisputeTypes\Pages\ManageDisputeTypes;
use App\Filament\Admin\Resources\Reference\ReferenceResource;
use App\Filament\Admin\Support\CaseCategoryFields;
use App\Models\Reference\DisputeType;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;

class DisputeTypeResource extends ReferenceResource
{
    protected static ?string $model = DisputeType::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?int $navigationSort = 18;

    protected static ?string $slug = 'reference/dispute-types';

    public static function key(): string
    {
        return 'dispute_types';
    }

    protected static function extraFormFields(): array
    {
        return [
            TextInput::make('code')->label(__('reference.fields.code'))->maxLength(32)->unique(ignoreRecord: true),
            CaseCategoryFields::checkboxList(),
        ];
    }

    protected static function extraColumns(): array
    {
        return [
            TextColumn::make('code')->label(__('reference.fields.code'))->searchable()->sortable()->toggleable(),
            CaseCategoryFields::column(),
        ];
    }

    public static function csvColumns(): array
    {
        return [
            ...parent::csvColumns(),
            'code' => ['rules' => ['nullable', 'string', 'max:32']],
            'case_categories' => CaseCategoryFields::csvColumn(),
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageDisputeTypes::route('/'),
        ];
    }
}
