<?php

namespace App\Filament\Admin\Resources\Reference\Judges\Pages;

use App\Filament\Admin\Resources\Reference\Judges\JudgeResource;
use App\Filament\Admin\Resources\Reference\Profiles\ViewProfile;
use App\Models\Reference\Judge;
use App\Services\Profiles\ProfileStatistics;
use Illuminate\Support\Facades\Gate;

/**
 * A judge's profile: the cases they preside over and, for the people who analyse the data, how those cases ended.
 */
class ViewJudge extends ViewProfile
{
    protected static string $resource = JudgeResource::class;

    protected function profileView(): string
    {
        return 'filament.admin.profiles.person';
    }

    protected function profileData(ProfileStatistics $statistics): array
    {
        /** @var Judge $judge */
        $judge = $this->getRecord();

        return [
            'kind' => 'judge',
            'name' => $judge->name,
            'role' => __('profiles.roles.judge'),
            'place' => $judge->court?->label(),
            'stats' => Gate::allows('viewStatistics', Judge::class) ? $statistics->judge($judge) : null,
        ];
    }
}
