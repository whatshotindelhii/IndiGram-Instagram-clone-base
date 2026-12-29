<?php
declare(strict_types=1);
// Copy this file to mail.php. Use a dedicated Gmail App Password, never your normal password.
return [
    'enabled' => false,
    'host' => 'smtp.gmail.com',
    'port' => 587,
    'encryption' => 'tls',
    'username' => 'YOUR_EMAIL_ADDRESS',
    'password' => 'YOUR_GMAIL_APP_PASSWORD',
    'from_email' => 'YOUR_EMAIL_ADDRESS',
    'from_name' => 'IndiGram',
];
