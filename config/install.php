<?php

// Used once, by DatabaseSeeder on a new installation. There is no default password.
return [
    // The password itself is read from SEED_ADMIN_PASSWORD while seeding, never from here:
    // config:cache would write it in plain text to bootstrap/cache/config.php.
    'admin_email' => env('SEED_ADMIN_EMAIL'),

    // Passwords published in earlier versions of this repository.
    'public_passwords' => ['asddsa123'],
    'minimum_password_length' => 12,
];
