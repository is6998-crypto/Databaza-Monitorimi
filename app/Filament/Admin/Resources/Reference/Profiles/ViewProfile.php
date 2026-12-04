<?php

namespace App\Filament\Admin\Resources\Reference\Profiles;

use App\Models\Reference\ReferenceModel;
use App\Services\Profiles\ProfileStatistics;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;

/**
 * A person's profile page, opened from the reference data (or from a case or hearing): who they are, the numbers
 * (ProfileStatistics) and, under them, their cases and hearings.
 */
abstract class ViewProfile extends ViewRecord
{
    /** Blade view of the numbers. */
    abstract protected function profileView(): string;

    /**
     * @return array<string, mixed>
     */
    abstract protected function profileData(ProfileStatistics $statistics): array;

    /**
     * A profile can be open to people who may not see the reference list (a monitor opening a judge from a case).
     * The record itself is checked on every request by ViewRecord::authorizeAccess() (the policy's view).
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof Model ? static::getResource()::canView($record) : auth()->check();
    }

    /**
     * Skips Filament's resource-wide check (the list's viewAny): the record check above runs on every request.
     */
    public static function authorizeResourceAccess(): void {}

    public function getTitle(): string|Htmlable
    {
        $record = $this->getRecord();

        return $record instanceof ReferenceModel ? $record->label() : parent::getTitle();
    }

    public function getBreadcrumb(): string
    {
        return __('profiles.breadcrumb');
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            View::make($this->profileView())->viewData(fn (): array => $this->profileData(app(ProfileStatistics::class))),
        ]);
    }

    /**
     * @return array<class-string>
     */
    public function getRelationManagers(): array
    {
        return [ProfileCasesRelationManager::class, ProfileHearingsRelationManager::class];
    }
}
