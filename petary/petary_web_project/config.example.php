<?php
// Rename to config.php and edit for your local MySQL environment.
return [
    'db_host' => '127.0.0.1',
    'db_port' => '3306',
    'db_name' => 'petary_booking',
    'db_user' => 'root',
    'db_pass' => '',
    // Your deployment base path, e.g. /petary_web_project
    'base_path' => '/petary_web_project',
    'timezone' => 'Asia/Kuching',
    'session_secure' => false, // Set true when deployed over HTTPS.
    'allowed_email_domain' => '', // Optional: 'siswa.unimas.my' for student accounts
];
