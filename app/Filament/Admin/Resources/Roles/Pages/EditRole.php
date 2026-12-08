<?php

namespace App\Filament\Admin\Resources\Roles\Pages;

use App\Filament\Admin\Resources\Roles\RoleResource;
use BezhanSalleh\FilamentShield\Resources\Roles\Pages\EditRole as ShieldEditRole;
use Filament\Actions\DeleteAction;
use Illuminate\Database\Eloquent\Model;

class EditRole extends ShieldEditRole
{
    protected static string $resource = RoleResource::class;

    protected function getActions(): array
    {
        return [
            DeleteAction::make()->hidden(fn (Model $record): bool => RoleResource::isBuiltIn($record)),
        ];
    }
}
