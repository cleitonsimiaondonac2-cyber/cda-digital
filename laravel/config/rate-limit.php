<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Rate Limiting Configuration
    |--------------------------------------------------------------------------
    |
    | This configuration defines the rate limiters for various endpoints
    | in the application. These are used by the RateLimiter facade.
    |
    */

    'limiters' => [

        /*
         * Authentication Rate Limiters
         */
        'login' => [
            'max_attempts' => env('RATE_LIMIT_LOGIN_MAX', 5),
            'decay_minutes' => env('RATE_LIMIT_LOGIN_DECAY', 10),
            'lockout_time' => env('RATE_LIMIT_LOGIN_LOCKOUT', 15), // minutes
        ],

        'two-factor' => [
            'max_attempts' => env('RATE_LIMIT_2FA_MAX', 5),
            'decay_minutes' => env('RATE_LIMIT_2FA_DECAY', 10),
            'lockout_time' => env('RATE_LIMIT_2FA_LOCKOUT', 15),
        ],

        'password-reset' => [
            'max_attempts' => env('RATE_LIMIT_PASSWORD_RESET_MAX', 3),
            'decay_minutes' => env('RATE_LIMIT_PASSWORD_RESET_DECAY', 60),
            'lockout_time' => env('RATE_LIMIT_PASSWORD_RESET_LOCKOUT', 60),
        ],

        'registration' => [
            'max_attempts' => env('RATE_LIMIT_REGISTRATION_MAX', 3),
            'decay_minutes' => env('RATE_LIMIT_REGISTRATION_DECAY', 60),
            'lockout_time' => env('RATE_LIMIT_REGISTRATION_LOCKOUT', 60),
        ],

        'email-verification' => [
            'max_attempts' => env('RATE_LIMIT_EMAIL_VERIFICATION_MAX', 5),
            'decay_minutes' => env('RATE_LIMIT_EMAIL_VERIFICATION_DECAY', 10),
            'lockout_time' => env('RATE_LIMIT_EMAIL_VERIFICATION_LOCKOUT', 15),
        ],

        /*
         * API Rate Limiters
         */
        'api' => [
            'max_attempts' => env('RATE_LIMIT_API_MAX', 60),
            'decay_minutes' => env('RATE_LIMIT_API_DECAY', 1),
        ],

        'api-auth' => [
            'max_attempts' => env('RATE_LIMIT_API_AUTH_MAX', 10),
            'decay_minutes' => env('RATE_LIMIT_API_AUTH_DECAY', 1),
        ],

        /*
         * Contact Form Rate Limiter
         */
        'contact' => [
            'max_attempts' => env('RATE_LIMIT_CONTACT_MAX', 5),
            'decay_minutes' => env('RATE_LIMIT_CONTACT_DECAY', 10),
        ],

        'newsletter' => [
            'max_attempts' => env('RATE_LIMIT_NEWSLETTER_MAX', 3),
            'decay_minutes' => env('RATE_LIMIT_NEWSLETTER_DECAY', 60),
        ],

        /*
         * Document Download Rate Limiter
         */
        'document-download' => [
            'max_attempts' => env('RATE_LIMIT_DOC_DOWNLOAD_MAX', 20),
            'decay_minutes' => env('RATE_LIMIT_DOC_DOWNLOAD_DECAY', 1),
        ],

        /*
         * Search Rate Limiter
         */
        'search' => [
            'max_attempts' => env('RATE_LIMIT_SEARCH_MAX', 30),
            'decay_minutes' => env('RATE_LIMIT_SEARCH_DECAY', 1),
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Global Rate Limiting
    |--------------------------------------------------------------------------
    |
    | Apply global rate limiting to all routes.
    |
    */

    'global' => [
        'enabled' => env('RATE_LIMIT_GLOBAL_ENABLED', false),
        'max_attempts' => env('RATE_LIMIT_GLOBAL_MAX', 1000),
        'decay_minutes' => env('RATE_LIMIT_GLOBAL_DECAY', 1),
    ],

];