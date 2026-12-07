<?php
// This template is NOT used by the app. Create private/config.php on the server.
// Never put the real config in GitHub or in the web directory.
return [
    'db_host' => 'db.r4.active24.cz',
    'db_port' => 3317,
    'db_name' => 'drift_academy',
    'db_user' => 'drift_admin',
    'db_password' => '',
    'admin_password_hash' => '', // password_hash($password, PASSWORD_DEFAULT)
    'session_secret' => '', // bin2hex(random_bytes(32))
    'encryption_key' => '', // bin2hex(random_bytes(32)); NEVER rotate without migration
    'smtp_host' => '', // exact hostname from ACTIVE24 email account details
    'smtp_port' => 465,
    'smtp_user' => 'info@drift-academy.sk',
    'smtp_password' => '',
];
