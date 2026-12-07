<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Localisation
    |--------------------------------------------------------------------------
    | Albanian is the default language, English is fully translated and the
    | structure is Serbian-ready (reference data has nullable name_sr columns).
    */

    'supported_locales' => array_values(array_filter(explode(',', (string) env('APP_SUPPORTED_LOCALES', 'sq,en,sr')))),

    'locale_labels' => [
        'sq' => 'Shqip',
        'en' => 'English',
        'sr' => 'Srpski',
    ],

    // Dates are stored in UTC and displayed in Kosovo time.
    'display_timezone' => env('APP_DISPLAY_TIMEZONE', 'Europe/Belgrade'),

    // backup:restore-check fails when the newest backup is older than this.
    'backups' => [
        'restore_check_max_age_days' => (int) env('BACKUP_RESTORE_CHECK_MAX_AGE_DAYS', 2),
    ],

    // E-mail to the administrators when the application fails (no personal data; each error at most once an hour).
    'error_alerts' => [
        'enabled' => (bool) env('ERROR_ALERTS_ENABLED', env('APP_ENV') === 'production'),
        'email' => env('ERROR_ALERT_EMAIL', env('BACKUP_NOTIFICATION_EMAIL')),
        'per_hour' => (int) env('ERROR_ALERTS_PER_HOUR', 20),
    ],

    // Hearing calendar: editors hear about hearings of high-priority cases that nobody attends within this many days.
    'calendar' => [
        'unstaffed_warning_days' => 7,
    ],

    // Coverage page (editors): the numbers of days behind each check.
    'coverage' => [
        'not_followed_days' => 60,      // active case with no monitored hearing for this long
        'report_after_days' => 3,       // hearing held this long ago and still no report…
        'report_window_days' => 90,     // …within this many days (older ones are history, not a task)
        'missed_hearings_days' => 30,   // planned hearings missed within this many days
        'stale_draft_days' => 14,       // draft or returned record untouched for this long
    ],
    'date_format' => 'd.m.Y',
    'datetime_format' => 'd.m.Y H:i',

    /*
    |--------------------------------------------------------------------------
    | Sessions
    |--------------------------------------------------------------------------
    | Idle timeout = SESSION_LIFETIME minutes. A warning modal with an
    | "extend" button appears this many seconds before the session expires.
    */

    'idle_warning_seconds' => (int) env('SESSION_IDLE_WARNING_SECONDS', 120),

    /*
    |--------------------------------------------------------------------------
    | Privacy
    |--------------------------------------------------------------------------
    */

    // Public aggregate cells below this value are suppressed ("<5").
    'suppression_threshold' => 5,

    // Key for the HMAC blind index that makes encrypted party names searchable.
    'blind_index_key' => env('BLIND_INDEX_KEY'),

    /*
    |--------------------------------------------------------------------------
    | Attachments
    |--------------------------------------------------------------------------
    */

    'attachments' => [
        'disk' => env('ATTACHMENTS_DISK', env('FILESYSTEM_DISK', 'local')),
        'max_kb' => 20 * 1024,
        'mimes' => ['application/pdf', 'image/jpeg', 'image/png'],
        'signed_url_minutes' => 10,
    ],

    /*
    |--------------------------------------------------------------------------
    | Researcher API
    |--------------------------------------------------------------------------
    */

    /*
    | Security headers (App\Http\Middleware\SecurityHeaders). CSP_MODE: enforce, report-only or off.
    | HSTS is only sent over HTTPS.
    */
    'security' => [
        'csp' => env('CSP_MODE', 'enforce'),
        'hsts' => (bool) env('HSTS_ENABLED', true),
        'hsts_max_age' => (int) env('HSTS_MAX_AGE', 31536000),
        // Failed sign-ins per account before it is locked for login_lock_minutes (on top of
        // Filament's limit of 5 attempts per minute per IP address).
        'login_max_attempts' => (int) env('LOGIN_MAX_ATTEMPTS', 10),
        'login_lock_minutes' => (int) env('LOGIN_LOCK_MINUTES', 15),
        // Two-factor sign-in (authenticator app). Off: nobody is asked for a code. On: mandatory for staff in /admin
        // and the monitor app, optional for researchers (App\Support\TwoFactor).
        'mfa' => (bool) env('MFA_ENABLED', false),
    ],

    'api' => [
        'rate_limit_per_minute' => (int) env('API_RATE_LIMIT_PER_MINUTE', 60),
        'max_page_size' => 100,
    ],

    'data_use_agreement_version' => '2026-1',

    /*
    |--------------------------------------------------------------------------
    | Demo data
    |--------------------------------------------------------------------------
    | Demo users and fake records are only seeded outside production.
    */

    'seed_demo_data' => (bool) env('SEED_DEMO_DATA', false),
    'demo_password' => env('DEMO_PASSWORD', 'password'),
    'demo_cases' => (int) env('DEMO_CASES', 200),

];
