<?php

namespace App\Policies\Reference;

use App\Models\User;
use App\Support\Permissions;
use Illuminate\Database\Eloquent\Model;

/**
 * Prosecutors. Their profile (their cases) is open to staff who see cases; its statistics only to the people who
 * analyse the data.
 */
class ProsecutorPolicy extends ReferencePolicy
{
    protected function subject(): string
    {
        return 'Prosecutor';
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
