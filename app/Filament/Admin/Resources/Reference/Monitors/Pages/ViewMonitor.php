<?php

namespace App\Filament\Admin\Resources\Reference\Monitors\Pages;

use App\Filament\Admin\Resources\Reference\Monitors\MonitorResource;
use App\Filament\Admin\Resources\Reference\Profiles\ViewProfile;
use App\Models\Reference\Monitor;
use App\Services\Profiles\ProfileStatistics;

/**
 * A monitor's profile: courts, cases, hearings attended month by month, reports written and missing, what came
 * back for correction and the coming hearings. Seen by the monitor and by the people who manage the work.
 */
class ViewMonitor extends ViewProfile
{
    protected static string $resource = MonitorResource::class;

    protected function profileView(): string
    {
        return 'filament.admin.profiles.monitor';
    }

    protected function profileData(ProfileStatistics $statistics): array
    {
        /** @var Monitor $monitor */
        $monitor = $this->getRecord();

        return [
            'name' => $monitor->label(),
            'code' => $monitor->code,
            'stats' => $statistics->monitor($monitor),
        ];
    }
}
