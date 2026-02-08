<?php
$adminEmails = getenv('ROUTINA_ADMIN_EMAILS');
$adminEmails = $adminEmails ? array_map('trim', explode(',', $adminEmails)) : ['demo@routina.com'];
$appUrl = getenv('ROUTINA_APP_URL') ?: 'http://localhost';

return [
    'app_name' => 'Routina',
    'app_url' => $appUrl,

    // Admin access control
    'admin_emails' => $adminEmails,

    // Database Configuration
    // Options: 'sqlite', 'mysql', 'pgsql'
    'db_connection' => getenv('ROUTINA_DB_DRIVER') ?: 'mysql',
    'db_host' => getenv('ROUTINA_DB_HOST') ?: 'sql300.ezyro.com',
    // Set to 0 to use the driver's default (pgsql=5432, mysql=3306)
    'db_port' => (int)(getenv('ROUTINA_DB_PORT') ?: 3306),
    'db_name' => getenv('ROUTINA_DB_NAME') ?: 'ezyro_40939469_routina',
    'db_user' => getenv('ROUTINA_DB_USER') ?: 'ezyro_40939469',
    'db_pass' => getenv('ROUTINA_DB_PASS') ?: '',

    // Google OAuth Configuration
    'google_client_id' => getenv('ROUTINA_GOOGLE_CLIENT_ID') ?: '',
    'google_client_secret' => getenv('ROUTINA_GOOGLE_CLIENT_SECRET') ?: '',
    'google_redirect_uri' => getenv('ROUTINA_GOOGLE_REDIRECT_URI') ?: (rtrim($appUrl, '/') . '/auth/google/callback'),

    // Email Configuration
    'mail_from' => getenv('ROUTINA_MAIL_FROM') ?: 'noreply@routina.app',
    'mail_from_name' => getenv('ROUTINA_MAIL_FROM_NAME') ?: 'Routina',
    'smtp_host' => getenv('ROUTINA_SMTP_HOST') ?: '',
    'smtp_port' => (int)(getenv('ROUTINA_SMTP_PORT') ?: 587),
    'smtp_user' => getenv('ROUTINA_SMTP_USER') ?: '',
    'smtp_pass' => getenv('ROUTINA_SMTP_PASS') ?: '',
];
