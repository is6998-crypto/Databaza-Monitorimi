<?php

namespace App\Filament\Admin\Resources\Reference\Prosecutors\Pages;

use App\Filament\Admin\Resources\Reference\Profiles\ViewProfile;
use App\Filament\Admin\Resources\Reference\Prosecutors\ProsecutorResource;
use App\Models\Reference\Prosecutor;
use App\Services\Profiles\ProfileStatistics;
use Illuminate\Support\Facades\Gate;

/**
 * A prosecutor's profile: their cases and, for the people who analyse the data, their indictments, the judgments
 * in their cases and the sentences they asked for.
 */
class ViewProsecutor extends ViewProfile
{
    protected static string $resource = ProsecutorResource::class;

    protected function profileView(): string
    {
        return 'filament.admin.profiles.person';
    }

    protected function profileData(ProfileStatistics $statistics): array
    {
        /** @var Prosecutor $prosecutor */
        $prosecutor = $this->getRecord();

        return [
            'kind' => 'prosecutor',
            'name' => $prosecutor->name,
            'role' => __('profiles.roles.prosecutor'),
            'place' => $prosecutor->prosecutionOffice?->label(),
            'stats' => Gate::allows('viewStatistics', Prosecutor::class) ? $statistics->prosecutor($prosecutor) : null,
        ];
    }
}
