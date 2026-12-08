<?php

return [
    'model' => 'Korisnik',
    'plural' => 'Korisnici',
    'sections' => [
        'account' => 'Nalog',
        'roles' => 'Uloge i dozvole',
        'monitor' => 'Profil monitora',
    ],
    'fields' => [
        'name' => 'Ime',
        'email' => 'E-pošta',
        'password' => 'Lozinka',
        'locale' => 'Jezik',
        'is_active' => 'Aktivan',
        'roles' => 'Uloge',
        'mfa' => '2FA',
        'last_login_at' => 'Poslednja prijava',
        'monitor_code' => 'Šifra monitora',
        'monitor_phone' => 'Telefon',
        'monitor_courts' => 'Dodeljeni sudovi',
    ],
    'help' => [
        'password_keep' => 'Ostavite prazno da zadržite trenutnu lozinku.',
        'roles' => 'Samo superadministrator može da menja uloge. Svaka promena se beleži u revizijskom zapisu.',
        'monitor' => 'Monitori vide samo predmete u dodeljenim sudovima (i predmete koje su sami uneli ili koji su im dodeljeni).',
    ],
    'actions' => [
        'reset_mfa' => 'Resetuj 2FA',
        'reset_mfa_confirm' => 'Korisnik će pri sledećoj prijavi morati ponovo da podesi dvofaktorsku autentifikaciju.',
        'reset_mfa_done' => 'Dvofaktorska autentifikacija je resetovana.',
    ],
    // The permissions without a page of their own, in the role editor's "Custom permissions" tab (config/filament-shield.php).
    'permissions' => [
        'review_workflow' => 'Pregleda, odobrava ili vraća podneske',
        'publish_workflow' => 'Objavljuje odobrene podatke i izveštaje',
        'merge_reference' => 'Spaja duplirane referentne podatke',
        'import_reference' => 'Uvozi referentne podatke iz CSV-a',
        'export_data' => 'Izvozi podatke (CSV/XLSX)',
        'assign_monitor' => 'Dodeljuje monitore predmetima',
        'prioritize_case' => 'Određuje prioritet predmeta',
        'view_analytics' => 'Pregleda analitičke panele',
        'approve_researcher' => 'Odobrava naloge istraživača',
        'manage_settings' => 'Upravlja podešavanjima sistema',
        'view_any_attachment' => 'Dokumenti: pregled liste',
        'view_attachment' => 'Dokumenti: pregled',
        'create_attachment' => 'Dokumenti: otpremanje',
        'update_attachment' => 'Dokumenti: izmena',
        'delete_attachment' => 'Dokumenti: brisanje',
        'restore_attachment' => 'Dokumenti: vraćanje',
        'force_delete_attachment' => 'Dokumenti: trajno brisanje',
    ],
];
