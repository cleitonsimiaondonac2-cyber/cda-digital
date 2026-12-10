<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Content Security Policy Configuration
    |--------------------------------------------------------------------------
    |
    | This configuration defines the Content Security Policy directives for
    | the application. The policy is enforced via the CspMiddleware.
    |
    */

    'enabled' => env('CSP_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Report Only Mode
    |--------------------------------------------------------------------------
    |
    | When enabled, the policy will be sent as 'Content-Security-Policy-Report-Only'
    | which allows monitoring violations without blocking resources.
    |
    */

    'report_only' => env('CSP_REPORT_ONLY', false),

    /*
    |--------------------------------------------------------------------------
    | Report URI
    |--------------------------------------------------------------------------
    |
    | The endpoint where CSP violation reports will be sent.
    |
    */

    'report_uri' => env('CSP_REPORT_URI'),

    /*
    |--------------------------------------------------------------------------
    | Policy Directives
    |--------------------------------------------------------------------------
    |
    | Define the CSP directives. Each directive can have multiple values.
    | Use 'self', 'unsafe-inline', 'unsafe-eval', 'data:', 'blob:', etc.
    | Nonces are automatically generated for inline scripts/styles.
    |
    */

    'directives' => [
        'default-src' => ["'self'"],
        'script-src' => [
            "'self'",
            "'unsafe-inline'", // Required for Vite/Inline scripts in development
            "'unsafe-eval'",   // Required for Vite HMR in development
        ],
        'style-src' => [
            "'self'",
            "'unsafe-inline'", // Required for Vite/Inline styles
        ],
        'img-src' => [
            "'self'",
            'data:',
            'blob:',
        ],
        'font-src' => [
            "'self'",
            'data:',
        ],
        'connect-src' => [
            "'self'",
        ],
        'frame-src' => [
            "'self'",
        ],
        'object-src' => ["'none'"],
        'base-uri' => ["'self'"],
        'form-action' => ["'self'"],
        'frame-ancestors' => ["'none'"],
        'upgrade-insecure-requests' => true,
        'block-all-mixed-content' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Nonce Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for automatic nonce generation for inline scripts/styles.
    |
    */

    'nonce' => [
        'enabled' => true,
        'header_name' => 'X-CSP-Nonce',
    ],

    /*
    |--------------------------------------------------------------------------
    | Path Exceptions
    |--------------------------------------------------------------------------
    |
    | Paths that should be excluded from CSP enforcement.
    |
    */

    'except' => [
        '/up', // Health check endpoint
    ],

];