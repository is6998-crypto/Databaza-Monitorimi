<?php

namespace App\Support;

use Filament\Auth\MultiFactor\App\AppAuthentication;

/**
 * Two-factor sign-in (TOTP authenticator app) is switched with MFA_ENABLED, off by default. When on, staff must set
 * it up before using /admin and the monitor app, researchers may enable it, and the queue dashboard needs it; when
 * off, no one is asked for a code. The switch is read when the app boots (the panels register their routes then).
 */
final class TwoFactor
{
    public static function enabled(): bool
    {
        return (bool) config('courtwatch.security.mfa');
    }

    /**
     * Filament's providers: none when two-factor sign-in is off, which turns it off in both panels.
     *
     * @return list<AppAuthentication>
     */
    public static function providers(): array
    {
        return self::enabled() ? [AppAuthentication::make()->recoverable()->brandName('CourtWatch')] : [];
    }
}
