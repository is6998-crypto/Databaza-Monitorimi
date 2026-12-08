<?php

namespace App\Filament\Admin\Resources\Roles;

use App\Enums\Role as RoleEnum;
use App\Filament\Admin\Resources\Roles\Pages\CreateRole;
use App\Filament\Admin\Resources\Roles\Pages\EditRole;
use App\Filament\Admin\Resources\Roles\Pages\ListRoles;
use App\Filament\Admin\Resources\Roles\Pages\ViewRole;
use BezhanSalleh\FilamentShield\Resources\Roles\RoleResource as ShieldRoleResource;
use BezhanSalleh\FilamentShield\Support\Utils;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Unique;

/**
 * Shield's role page with the roles under their translated names.
 *
 * Shield shows the stored key in English ("Super Admin") and a "guard" field and column
 * that only ever say "web". Having a class named RoleResource among the panel's own
 * resources stops the plugin from registering its copy.
 *
 * The five built-in roles keep their key and cannot be deleted from here: the code finds
 * them by name (App\Enums\Role). RolePolicy says the same, but a Super Admin passes every
 * gate (Gate::before), so the page enforces it by not offering the action.
 */
class RoleResource extends ShieldRoleResource
{
    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->schema([
                        TextInput::make('name')
                            ->label(__('filament-shield::filament-shield.field.name'))
                            ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule): Unique => $rule->where('guard_name', Utils::getFilamentAuthGuard()))
                            ->required()
                            ->maxLength(255)
                            ->disabled(fn (?Model $record): bool => self::isBuiltIn($record))
                            ->helperText(fn (?Model $record): ?string => self::isBuiltIn($record) ? self::roleLabel((string) $record?->getAttribute('name')) : null),
                        Hidden::make('guard_name')->default(Utils::getFilamentAuthGuard()),
                        static::getSelectAllFormComponent(),
                    ])
                    ->columns(['sm' => 2])
                    ->columnSpanFull(),
                static::getShieldFormComponents(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->weight(FontWeight::Medium)
                    ->label(__('filament-shield::filament-shield.column.name'))
                    ->formatStateUsing(fn (string $state): string => self::roleLabel($state))
                    ->searchable(),
                TextColumn::make('permissions_count')
                    ->badge()
                    ->label(__('filament-shield::filament-shield.column.permissions'))
                    ->counts('permissions')
                    ->color('primary'),
                TextColumn::make('updated_at')
                    ->label(__('filament-shield::filament-shield.column.updated_at'))
                    ->dateTime(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->hidden(fn (Model $record): bool => self::isBuiltIn($record)),
            ])
            ->checkIfRecordIsSelectableUsing(fn (Model $record): bool => ! self::isBuiltIn($record))
            ->toolbarActions([
                DeleteBulkAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRoles::route('/'),
            'create' => CreateRole::route('/create'),
            'view' => ViewRole::route('/{record}'),
            'edit' => EditRole::route('/{record}/edit'),
        ];
    }

    // Mid-sentence in buttons and titles ("Krijo rol"): no capital.
    public static function getModelLabel(): string
    {
        return Str::lcfirst(parent::getModelLabel());
    }

    public static function getRecordTitle(?Model $record): string
    {
        return $record === null ? static::getModelLabel() : self::roleLabel((string) $record->getAttribute('name'));
    }

    public static function isBuiltIn(?Model $record): bool
    {
        return $record !== null && RoleEnum::tryFrom((string) $record->getAttribute('name')) !== null;
    }

    /**
     * The five roles of the platform under their translated name; a role added
     * by hand keeps its own name.
     */
    public static function roleLabel(string $name): string
    {
        return RoleEnum::tryFrom($name)?->getLabel() ?? Str::headline($name);
    }
}
