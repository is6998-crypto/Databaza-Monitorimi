<?php

namespace App\Filament\Admin\Resources\Reference;

use App\Filament\Admin\Actions\ImportCsvAction;
use Filament\Actions\CreateAction;
use Illuminate\Support\Facades\Gate;

/**
 * Header actions shared by every reference-table page: create, CSV import and template.
 */
trait ManagesReferenceRecords
{
    protected function getHeaderActions(): array
    {
        /** @var class-string<ReferenceResource> $resource */
        $resource = static::getResource();
        $importer = $resource::csvImporter();

        return [
            CreateAction::make(),
            ImportCsvAction::make($resource::referenceModel(), $importer),
            // The template is only of use to the people who may import (monitors and analysts only read the lists).
            ImportCsvAction::template($resource::key(), $importer)
                ->visible(fn (): bool => Gate::allows('import', $resource::referenceModel())),
        ];
    }
}
