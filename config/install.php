<?php

// Used once, by DatabaseSeeder on a new installation. There is no default password.
return [
    'admin_email' => env('SEED_ADMIN_EMAIL'),
    'admin_password' => env('SEED_ADMIN_PASSWORD', env('SEED_DEFAULT_PASSWORD')),

    // Passwords published in earlier versions of this repository.
    'public_passwords' => ['asddsa123'],
    'minimum_password_length' => 12,
];
