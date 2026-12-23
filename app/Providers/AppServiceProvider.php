<?php

namespace App\Providers;

use App\Listeners\AuditAuthenticationEvents;
use App\Listeners\AuditPermissionChanges;
use App\Listeners\CheckApplicationHealth;
use App\Models\AdministrativeCaseDetail;
use App\Models\CaseParty;
use App\Models\CaseStage;
use App\Models\Charge;
use App\Models\CivilCaseDetail;
use App\Models\Measure;
use App\Models\Sentence;
use App\Models\User;
use App\Observers\RecentValuesObserver;
use App\Policies\ActivityPolicy;
use App\Policies\CaseChildPolicy;
use App\Policies\RolePolicy;
use App\Support\PublicUrl;
use App\Support\Translation\LocaleAliasLoader;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource as FilamentResource;
use Filament\Schemas\Schema;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Facades\FilamentIcon;
use Filament\Support\Facades\FilamentTimezone;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Tables\View\TablesIconAlias;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Events\PermissionAttachedEvent;
use Spatie\Permission\Events\PermissionDetachedEvent;
use Spatie\Permission\Events\RoleAttachedEvent;
use Spatie\Permission\Events\RoleDetachedEvent;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Package strings for "sr" come from their "sr_Latn" files (Filament has no plain "sr"). The translation
        // provider is deferred and binds its own loader later, so the loader is replaced when it is first built.
        $this->app->extend('translation.loader', fn ($loader, $app) => new LocaleAliasLoader(
            $app['files'],
            [base_path('vendor/laravel/framework/src/Illuminate/Translation/lang'), $app['path.lang']],
            ['sr' => 'sr_Latn'],
        ));
    }

    public function boot(): void
    {
        // Super Admin can do everything (proposal B4). Workflow state rules still apply in the services.
        Gate::before(fn (User $user): ?bool => $user->isSuperAdmin() ? true : null);

        $this->registerPolicies();

        // The role editor (Filament Shield) names each resource's permission list after the resource class and
        // hides its label; without one, screen readers read the class path. Give it the resource's own
        // translated name (still visually hidden).
        CheckboxList::configureUsing(function (CheckboxList $list): void {
            $name = $list->getName();

            if (class_exists($name) && is_subclass_of($name, FilamentResource::class)) {
                $list->label(fn (): string => $name::getPluralModelLabel());
            }
        });

        $this->configureDates();
        $this->configureLists();
        $this->configureAuditing();
        $this->configureRateLimiting();

        RecentValuesObserver::register();

        Event::listen(DiagnosingHealth::class, CheckApplicationHealth::class);

        // Links are https behind TLS, and use APP_URL behind a forwarding address (Codespaces).
        PublicUrl::configure($this->app);
    }

    private function registerPolicies(): void
    {
        Gate::policy(Activity::class, ActivityPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);

        foreach ([CaseParty::class, Charge::class, CaseStage::class, Measure::class, Sentence::class, AdministrativeCaseDetail::class, CivilCaseDetail::class] as $child) {
            Gate::policy($child, CaseChildPolicy::class);
        }
    }

    /**
     * Store in UTC, display in Kosovo time as dd.mm.yyyy (proposal B3).
     */
    private function configureDates(): void
    {
        $timezone = (string) config('courtwatch.display_timezone');
        $date = (string) config('courtwatch.date_format');
        $dateTime = (string) config('courtwatch.datetime_format');

        FilamentTimezone::set($timezone);

        Table::configureUsing(fn (Table $table) => $table
            ->defaultDateDisplayFormat($date)
            ->defaultDateTimeDisplayFormat($dateTime));

        Schema::configureUsing(fn (Schema $schema) => $schema
            ->defaultDateDisplayFormat($date)
            ->defaultDateTimeDisplayFormat($dateTime));

        DatePicker::configureUsing(fn (DatePicker $picker) => $picker
            ->native(false)
            ->displayFormat($date)
            ->firstDayOfWeek(1));

        DateTimePicker::configureUsing(fn (DateTimePicker $picker) => $picker
            ->native(false)
            ->firstDayOfWeek(1));

        // Design: one yellow call to action per screen; editing is a secondary (white) button.
        EditAction::configureUsing(fn (EditAction $action) => $action->color('gray'));
        ViewAction::configureUsing(fn (ViewAction $action) => $action->color('gray'));

        // The upload widget (FilePond) has no Albanian translation and showed "Drag & Drop your files or Browse"
        // on Albanian pages. A disabled field keeps Filament's own "no files uploaded" text.
        FileUpload::configureUsing(fn (FileUpload $upload) => $upload
            ->placeholder(fn (FileUpload $component): ?string => $component->isDisabled() ? null : (string) __('app.file_upload.idle')));

        // Design: a badge is yellow only when its state says so (WorkflowStatus and the other enums with a
        // colour). A category without one (hearing type, court level, a department) used to get Filament's
        // default, the solid yellow of the page's main button; it is a quiet grey chip instead.
        TextColumn::configureUsing(fn (TextColumn $column) => $column
            ->color(fn (mixed $state): ?string => $state instanceof HasColor ? $state->getColor() : ($column->isBadge() ? 'gray' : null)));

        TextEntry::configureUsing(fn (TextEntry $entry) => $entry
            ->color(fn (mixed $state): ?string => $state instanceof HasColor ? $state->getColor() : ($entry->isBadge() ? 'gray' : null)));
    }

    /**
     * Small design rules for every list in the panels.
     */
    private function configureLists(): void
    {
        // The filters button counts the active filters in a yellow bubble, and showed a yellow "0" on every list,
        // like an unread count. With no filter on, the bubble turns grey and the theme hides it
        // (`[data-filters-trigger]` in resources/css/filament/admin/theme.css).
        Action::configureUsing(function (Action $action): void {
            if ($action->getName() !== 'openFilters') {
                return;
            }

            $action
                ->badgeColor(fn (?string $badge): string => in_array($badge, [null, '', '0'], true) ? 'gray' : 'primary')
                ->extraAttributes(['data-filters-trigger' => 'true'], merge: true);
        });

        // An empty list showed a cross, which reads as an error; it is simply empty.
        FilamentIcon::register([TablesIconAlias::EMPTY_STATE => Heroicon::OutlinedInbox]);
    }

    /**
     * Logins, failed logins, logouts, password resets and permission changes are audited.
     */
    private function configureAuditing(): void
    {
        Event::listen(Login::class, [AuditAuthenticationEvents::class, 'login']);
        Event::listen(Failed::class, [AuditAuthenticationEvents::class, 'failed']);
        Event::listen(Logout::class, [AuditAuthenticationEvents::class, 'logout']);
        Event::listen(PasswordReset::class, [AuditAuthenticationEvents::class, 'passwordReset']);

        Event::listen(RoleAttachedEvent::class, [AuditPermissionChanges::class, 'roleAttached']);
        Event::listen(RoleDetachedEvent::class, [AuditPermissionChanges::class, 'roleDetached']);
        Event::listen(PermissionAttachedEvent::class, [AuditPermissionChanges::class, 'permissionAttached']);
        Event::listen(PermissionDetachedEvent::class, [AuditPermissionChanges::class, 'permissionDetached']);
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('api', function (Request $request) {
            $perMinute = (int) config('courtwatch.api.rate_limit_per_minute', 60);

            return Limit::perMinute($perMinute)->by($request->user()?->getAuthIdentifier() ?? $request->ip());
        });

        RateLimiter::for('portal-search', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));

        RateLimiter::for('monitor-sync', fn (Request $request) => Limit::perMinute(120)->by($request->user()?->getAuthIdentifier() ?? $request->ip()));
    }
}
