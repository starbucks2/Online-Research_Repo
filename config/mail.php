<?php
// PHPMailer configuration
return [
    'host' => 'smtp.gmail.com',
    'port' => 587,
    'smtp_secure' => 'tls',
    'smtp_auth' => true,
    'username' => 'juntillaroy@gmail.com',
    'password' => 'keto nfia djvw lpya', // It's better to use environment variables for this
    'from' => [
        'address' => 'juntillaroy@gmail.com',
        'name' => 'BNHS Research System'
    ]
];