<?php

namespace App\Policies\Reference;

use App\Models\User;
use App\Support\Permissions;
use Illuminate\Database\Eloquent\Model;

/**
 * Judges. Their profile (the cases they preside over) is open to staff who see cases; its statistics only to the
 * people who analyse the data.
 */
class JudgePolicy extends ReferencePolicy
{
    protected function subject(): string
    {
        return 'Judge';
    }

    public function view(User $user, Model $model): bool
    {
        return parent::view($user, $model) || $user->checkPermissionTo(Permissions::name('ViewAny', 'CourtCase'));
    }

    public function viewStatistics(User $user): bool
    {
        return $user->checkPermissionTo(Permissions::VIEW_ANALYTICS);
    }
}
