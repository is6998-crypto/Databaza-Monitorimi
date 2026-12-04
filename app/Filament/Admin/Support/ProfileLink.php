<?php

namespace App\Filament\Admin\Support;

use App\Filament\Admin\Resources\Reference\Judges\JudgeResource;
use App\Filament\Admin\Resources\Reference\Monitors\MonitorResource;
use App\Filament\Admin\Resources\Reference\Prosecutors\ProsecutorResource;
use App\Models\Reference\Judge;
use App\Models\Reference\Monitor;
use App\Models\Reference\Prosecutor;

/**
 * The profile page a person's name links to on a case or hearing page — or nothing, when the viewer may not open it.
 */
final class ProfileLink
{
    public static function to(Judge|Prosecutor|Monitor|null $person): ?string
    {
        return match (true) {
            $person instanceof Judge => JudgeResource::profileUrl($person),
            $person instanceof Prosecutor => ProsecutorResource::profileUrl($person),
            $person instanceof Monitor => MonitorResource::profileUrl($person),
            default => null,
        };
    }
}
