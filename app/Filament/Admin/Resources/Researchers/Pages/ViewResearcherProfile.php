<?php

namespace App\Filament\Admin\Resources\Researchers\Pages;

use App\Filament\Admin\Resources\Researchers\ResearcherProfileResource;
use App\Models\ResearcherProfile;
use Filament\Resources\Pages\ViewRecord;

class ViewResearcherProfile extends ViewRecord
{
    protected static string $resource = ResearcherProfileResource::class;

    // The researcher's name ("Pamje hulumtues" said nothing), the institution under it.
    public function getTitle(): string
    {
        /** @var ResearcherProfile $profile */
        $profile = $this->getRecord();

        return $profile->user->name;
    }

    public function getSubheading(): ?string
    {
        /** @var ResearcherProfile $profile */
        $profile = $this->getRecord();

        return collect([$profile->institution, $profile->status->getLabel()])->filter()->implode(' · ') ?: null;
    }

    protected function getHeaderActions(): array
    {
        return ResearcherProfileResource::reviewActions();
    }
}
