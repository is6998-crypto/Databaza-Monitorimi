<?php

use App\Enums\Role;
use App\Filament\Admin\Resources\Roles\Pages\EditRole;
use App\Filament\Admin\Resources\Roles\Pages\ListRoles;
use App\Filament\Admin\Resources\Roles\RoleResource;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Spatie\Permission\Models\Role as RoleModel;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
});

it('serves the roles page from the app, not from the plugin', function () {
    $resources = Filament::getPanel('admin')->getResources();

    expect($resources)->toContain(RoleResource::class)
        ->and($resources)->not->toContain(BezhanSalleh\FilamentShield\Resources\Roles\RoleResource::class);
});

it('lists the roles under their translated names, without the guard column', function () {
    $this->actingAs(userWithRole(Role::SuperAdmin));

    Livewire::test(ListRoles::class)
        ->assertOk()
        ->assertSee(Role::SuperAdmin->getLabel())
        ->assertSee(Role::Editor->getLabel())
        ->assertDontSee('Super Admin')
        ->assertTableColumnDoesNotExist('guard_name');

    $this->get(RoleResource::getUrl('index'))->assertOk()->assertSee(__('filament-shield::filament-shield.resource.label.roles'));
});

it('keeps every permission of a role when it is saved in the editor, and names them in the user\'s language', function () {
    $this->actingAs(userWithRole(Role::SuperAdmin));

    foreach (Role::cases() as $case) {
        $role = RoleModel::findByName($case->value, 'web');
        $before = $role->permissions()->pluck('name')->sort()->values()->all();

        Livewire::test(EditRole::class, ['record' => $role->getRouteKey()])->call('save')->assertHasNoFormErrors();

        expect($role->fresh()->permissions()->pluck('name')->sort()->values()->all())->toBe($before);
    }

    Livewire::test(EditRole::class, ['record' => RoleModel::findByName(Role::Monitor->value, 'web')->getRouteKey()])
        ->assertSee(__('users.permissions.create_attachment'))
        ->assertSee(__('users.permissions.review_workflow'));
});

it('titles a role by its translated name', function () {
    $this->actingAs(userWithRole(Role::SuperAdmin));
    $role = RoleModel::findByName(Role::Monitor->value, 'web');

    expect(RoleResource::getRecordTitle($role))->toBe(Role::Monitor->getLabel());
});

it('keeps the built-in roles: their key is locked and they cannot be deleted, also by a Super Admin', function () {
    $this->actingAs(userWithRole(Role::SuperAdmin));
    $monitor = RoleModel::findByName(Role::Monitor->value, 'web');
    $permissions = $monitor->permissions()->count();

    Livewire::test(EditRole::class, ['record' => $monitor->getRouteKey()])
        ->assertFormFieldIsDisabled('name')
        ->assertActionHidden('delete')
        ->fillForm(['name' => 'renamed'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($monitor->fresh()->name)->toBe(Role::Monitor->value)
        ->and($monitor->fresh()->permissions()->count())->toBe($permissions);

    Livewire::test(ListRoles::class)->assertTableActionHidden('delete', $monitor);

    $custom = RoleModel::create(['name' => 'observer', 'guard_name' => 'web']);

    Livewire::test(ListRoles::class)->assertTableActionVisible('delete', $custom);
    Livewire::test(EditRole::class, ['record' => $custom->getRouteKey()])
        ->assertFormFieldIsEnabled('name')
        ->callAction('delete');

    expect(RoleModel::query()->where('name', 'observer')->exists())->toBeFalse();
});
