<?php

namespace App\Policies\Reference;

use App\Models\Reference\Monitor;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Monitors. A monitor sees their own profile (their workload); the people who manage or analyse the work see
 * everyone's.
 */
class MonitorPolicy extends ReferencePolicy
{
    protected function subject(): string
    {
        return 'Monitor';
    }

    public function view(User $user, Model $model): bool
    {
        return parent::view($user, $model) || ($model instanceof Monitor && $model->user_id === $user->id);
    }
}
