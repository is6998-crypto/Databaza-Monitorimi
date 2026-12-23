<?php

return [
    'model' => 'User',
    'plural' => 'Users',
    'sections' => [
        'account' => 'Account',
        'roles' => 'Roles and permissions',
        'monitor' => 'Monitor profile',
    ],
    'fields' => [
        'name' => 'Name',
        'email' => 'Email',
        'password' => 'Password',
        'locale' => 'Language',
        'is_active' => 'Active',
        'roles' => 'Roles',
        'mfa' => '2FA',
        'last_login_at' => 'Last login',
        'monitor_code' => 'Monitor code',
        'monitor_phone' => 'Phone',
        'monitor_courts' => 'Assigned courts',
    ],
    'help' => [
        'password_keep' => 'Leave empty to keep the current password.',
        'roles' => 'Only a Super Admin can change roles. Every change is recorded in the audit log.',
        'monitor' => 'Monitors only see cases in their assigned courts (plus cases they created or are assigned to).',
    ],
    'actions' => [
        'reset_mfa' => 'Reset 2FA',
        'reset_mfa_confirm' => 'The user will have to set up two-factor authentication again at the next login.',
        'reset_mfa_done' => 'Two-factor authentication was reset.',
    ],
    // The permissions without a page of their own, in the role editor's "Custom permissions" tab (config/filament-shield.php).
    'permissions' => [
        'review_workflow' => 'Review, approve or return submissions',
        'publish_workflow' => 'Publish approved records and reports',
        'merge_reference' => 'Merge duplicate reference data',
        'import_reference' => 'Import reference data from CSV',
        'export_data' => 'Export data (CSV/XLSX)',
        'assign_monitor' => 'Assign monitors to cases',
        'prioritize_case' => 'Set the priority of cases',
        'view_analytics' => 'View analytics dashboards',
        'approve_researcher' => 'Approve researcher accounts',
        'manage_settings' => 'Manage system settings',
        'view_any_attachment' => 'Documents: view the list',
        'view_attachment' => 'Documents: view',
        'create_attachment' => 'Documents: upload',
        'update_attachment' => 'Documents: update',
        'delete_attachment' => 'Documents: delete',
        'restore_attachment' => 'Documents: restore',
        'force_delete_attachment' => 'Documents: delete permanently',
    ],
];
