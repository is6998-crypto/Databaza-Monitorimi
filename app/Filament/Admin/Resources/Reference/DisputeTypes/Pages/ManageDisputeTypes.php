<?php

namespace App\Filament\Admin\Resources\Reference\DisputeTypes\Pages;

use App\Filament\Admin\Resources\Reference\DisputeTypes\DisputeTypeResource;
use App\Filament\Admin\Resources\Reference\ManagesReferenceRecords;
use Filament\Resources\Pages\ManageRecords;

class ManageDisputeTypes extends ManageRecords
{
    use ManagesReferenceRecords;

    protected static string $resource = DisputeTypeResource::class;
}
