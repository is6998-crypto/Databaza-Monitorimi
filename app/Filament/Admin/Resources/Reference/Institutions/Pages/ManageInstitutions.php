<?php

namespace App\Filament\Admin\Resources\Reference\Institutions\Pages;

use App\Filament\Admin\Resources\Reference\Institutions\InstitutionResource;
use App\Filament\Admin\Resources\Reference\ManagesReferenceRecords;
use Filament\Resources\Pages\ManageRecords;

class ManageInstitutions extends ManageRecords
{
    use ManagesReferenceRecords;

    protected static string $resource = InstitutionResource::class;
}
