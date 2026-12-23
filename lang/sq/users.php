<?php

return [
    'model' => 'Përdorues',
    'plural' => 'Përdoruesit',
    'sections' => [
        'account' => 'Llogaria',
        'roles' => 'Rolet dhe lejet',
        'monitor' => 'Profili i monitoruesit',
    ],
    'fields' => [
        'name' => 'Emri',
        'email' => 'Email',
        'password' => 'Fjalëkalimi',
        'locale' => 'Gjuha',
        'is_active' => 'Aktiv',
        'roles' => 'Rolet',
        'mfa' => '2FA',
        'last_login_at' => 'Kyçja e fundit',
        'monitor_code' => 'Kodi i monitoruesit',
        'monitor_phone' => 'Telefoni',
        'monitor_courts' => 'Gjykatat e caktuara',
    ],
    'help' => [
        'password_keep' => 'Lëreni bosh për të mbajtur fjalëkalimin aktual.',
        'roles' => 'Vetëm Super administratori mund t\'i ndryshojë rolet. Çdo ndryshim regjistrohet në regjistrin e auditimit.',
        'monitor' => 'Monitoruesit shohin vetëm lëndët në gjykatat e caktuara (dhe lëndët që i kanë krijuar ose u janë caktuar).',
    ],
    'actions' => [
        'reset_mfa' => 'Rivendos 2FA',
        'reset_mfa_confirm' => 'Përdoruesi do të duhet ta konfigurojë sërish vërtetimin me dy faktorë në kyçjen e ardhshme.',
        'reset_mfa_done' => 'Vërtetimi me dy faktorë u rivendos.',
    ],
    // The permissions without a page of their own, in the role editor's "Custom permissions" tab (config/filament-shield.php).
    'permissions' => [
        'review_workflow' => 'Shqyrton, aprovon ose kthen dorëzimet',
        'publish_workflow' => 'Publikon të dhënat dhe raportet e aprovuara',
        'merge_reference' => 'Bashkon të dhënat referuese të dyfishta',
        'import_reference' => 'Importon të dhëna referuese nga CSV',
        'export_data' => 'Eksporton të dhëna (CSV/XLSX)',
        'assign_monitor' => 'Cakton monitoruesit në lëndë',
        'prioritize_case' => 'Cakton prioritetin e lëndëve',
        'view_analytics' => 'Shikon panelet analitike',
        'approve_researcher' => 'Aprovon llogaritë e hulumtuesve',
        'manage_settings' => 'Menaxhon cilësimet e sistemit',
        'view_any_attachment' => 'Dokumentet: shiko listën',
        'view_attachment' => 'Dokumentet: shiko',
        'create_attachment' => 'Dokumentet: ngarko',
        'update_attachment' => 'Dokumentet: përditëso',
        'delete_attachment' => 'Dokumentet: fshi',
        'restore_attachment' => 'Dokumentet: rikthe',
        'force_delete_attachment' => 'Dokumentet: fshi përgjithmonë',
    ],
];
