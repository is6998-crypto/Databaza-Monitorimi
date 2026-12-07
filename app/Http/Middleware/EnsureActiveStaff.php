<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\TwoFactor;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Staff-only areas outside the Filament panel (monitor PWA): active staff. When two-factor sign-in is on, they must
 * have set it up; users without it are sent to the panel, which forces the setup.
 */
class EnsureActiveStaff
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->is_active || ! $user->isStaff()) {
            abort(403);
        }

        if (TwoFactor::enabled() && ! $user->hasMultiFactorAuthentication()) {
            return $request->expectsJson()
                ? response()->json(['message' => __('monitor.mfa_required')], 403)
                : redirect('/admin');
        }

        return $next($request);
    }
}
