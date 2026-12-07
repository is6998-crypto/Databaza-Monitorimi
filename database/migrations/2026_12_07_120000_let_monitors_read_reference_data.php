<?php

use App\Enums\Role as RoleName;
use App\Support\Permissions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Monitors read the reference lists (courts, judges, prosecutors…), every list but the monitors'.
 * An existing installation is not re-seeded, so the default matrix is applied to its roles here.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('roles') || ! Role::query()->exists()) {
            return;
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $names = Permissions::for(Permissions::READ, Permissions::REFERENCE_SUBJECTS);

        foreach ($names as $name) {
            Permission::findOrCreate($name, 'web');
        }

        foreach (Permissions::matrix() as $roleName => $permissions) {
            $role = Role::query()->where('name', $roleName)->where('guard_name', 'web')->first();
            $grant = array_values(array_intersect($names, $permissions));

            if ($role !== null && $grant !== []) {
                $role->givePermissionTo($grant);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        if (! Schema::hasTable('roles')) {
            return;
        }

        $role = Role::query()->where('name', RoleName::Monitor->value)->where('guard_name', 'web')->first();

        if ($role === null) {
            return;
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (Permissions::for(Permissions::READ, Permissions::monitorReferenceSubjects()) as $name) {
            if ($role->hasPermissionTo($name)) {
                $role->revokePermissionTo($name);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
