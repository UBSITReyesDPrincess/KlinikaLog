<?php
// Copy this file to config.php (config.php is git-ignored) and fill in your own values.
//
// admin_hash: generate it once from a terminal, then paste the result below:
//   php -r "echo password_hash('your-admin-password', PASSWORD_DEFAULT);"
return [
    'host'   => 'localhost',
    'port'   => 3306,
    'dbname' => 'klinikadb',
    'user'   => 'root',
    'pass'   => '',

    // Hardcoded admin account (there is no admin row in the employee table).
    'admin_user' => 'admin',
    'admin_hash' => '$2y$12$JoVoav29xoJywndwSubtl.37bWM1tSi/2ymJhE565Zv5GxjOQr68q',
    'admin_name' => 'Administrator',   // shown on the Logins today page
];
