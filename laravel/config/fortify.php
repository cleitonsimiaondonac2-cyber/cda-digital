<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Fortify Guard
    |--------------------------------------------------------------------------
    |
    | The authentication guard that Fortify will use to authenticate users.
    |
    */

    'guard' => env('FORTIFY_GUARD', 'web'),

    /*
    |--------------------------------------------------------------------------
    | Password Confirmation Timeout
    |--------------------------------------------------------------------------
    |
    | The amount of time (in seconds) before the password confirmation
    | window expires and the user is asked to re-enter their password.
    |
    */

    'password_timeout' => env('FORTIFY_PASSWORD_TIMEOUT', 10800),

    /*
    |--------------------------------------------------------------------------
    | Username / Email
    |--------------------------------------------------------------------------
    |
    | This value defines the model attribute that should be used as the
    | username for authentication. Typically, this is the email address.
    |
    */

    'username' => env('FORTIFY_USERNAME', 'email'),

    /*
    |--------------------------------------------------------------------------
    | Email Verification
    |--------------------------------------------------------------------------
    |
    | When this option is enabled, Fortify will automatically handle the
    | email verification process for newly registered users.
    |
    */

    'email_verification' => env('FORTIFY_EMAIL_VERIFICATION', true),

    /*
    |--------------------------------------------------------------------------
    | Two Factor Authentication
    |--------------------------------------------------------------------------
    |
    | Configure two-factor authentication options for the application.
    | Admins are required to enable 2FA.
    |
    */

    'two_factor_authentication' => [
        'enabled' => env('FORTIFY_2FA_ENABLED', true),
        'force_admin' => env('FORTIFY_2FA_FORCE_ADMIN', true),
        'confirm_password' => env('FORTIFY_2FA_CONFIRM_PASSWORD', true),
        'confirmation_timeout' => env('FORTIFY_2FA_CONFIRMATION_TIMEOUT', 300),
        'view' => env('FORTIFY_2FA_VIEW', 'auth.two-factor-authentication'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Rate Limiting
    |--------------------------------------------------------------------------
    |
    | Configure rate limiting for authentication endpoints.
    |
    */

    'limiter' => [
        'login' => env('FORTIFY_LOGIN_LIMITER', 'login'),
        'two_factor' => env('FORTIFY_TWO_FACTOR_LIMITER', 'two-factor'),
        'password_reset' => env('FORTIFY_PASSWORD_RESET_LIMITER', 'password-reset'),
        'registration' => env('FORTIFY_REGISTRATION_LIMITER', 'registration'),
        'email_verification' => env('FORTIFY_EMAIL_VERIFICATION_LIMITER', 'email-verification'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Views
    |--------------------------------------------------------------------------
    |
    | Customize the views used by Fortify.
    |
    */

    'views' => [
        'login' => env('FORTIFY_LOGIN_VIEW', 'auth.login'),
        'register' => env('FORTIFY_REGISTER_VIEW', 'auth.register'),
        'password_reset' => env('FORTIFY_PASSWORD_RESET_VIEW', 'auth.passwords.email'),
        'password_confirm' => env('FORTIFY_PASSWORD_CONFIRM_VIEW', 'auth.passwords.confirm'),
        'two_factor_challenge' => env('FORTIFY_TWO_FACTOR_CHALLENGE_VIEW', 'auth.two-factor-challenge'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Home Path
    |--------------------------------------------------------------------------
    |
    | The path users will be redirected to after authentication.
    |
    */

    'home' => env('FORTIFY_HOME', '/'),

    /*
    |--------------------------------------------------------------------------
    | Features
    |--------------------------------------------------------------------------
    |
    | Enable or disable specific Fortify features.
    |
    */

    'features' => [
        'registration' => env('FORTIFY_REGISTRATION_ENABLED', false),
        'password_reset' => env('FORTIFY_PASSWORD_RESET_ENABLED', true),
        'email_verification' => env('FORTIFY_EMAIL_VERIFICATION_ENABLED', true),
        'two_factor_authentication' => env('FORTIFY_2FA_ENABLED', true),
        'update_profile_information' => env('FORTIFY_UPDATE_PROFILE_ENABLED', true),
        'update_passwords' => env('FORTIFY_UPDATE_PASSWORDS_ENABLED', true),
    ],

];