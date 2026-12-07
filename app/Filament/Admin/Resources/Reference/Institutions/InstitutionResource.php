<?php

namespace App\Filament\Admin\Resources\Reference\Institutions;

use App\Filament\Admin\Resources\Reference\Institutions\Pages\ManageInstitutions;
use App\Filament\Admin\Resources\Reference\ReferenceResource;
use App\Models\Reference\Institution;
use Filament\Support\Icons\Heroicon;

class InstitutionResource extends ReferenceResource
{
    protected static ?string $model = Institution::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?int $navigationSort = 17;

    protected static ?string $slug = 'reference/institutions';

    public static function key(): string
    {
        return 'institutions';
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageInstitutions::route('/'),
        ];
    }
}
