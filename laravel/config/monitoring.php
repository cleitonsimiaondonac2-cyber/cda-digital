<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Sentry Configuration
    |--------------------------------------------------------------------------
    |
    | Configure Sentry error tracking and performance monitoring.
    |
    */

    'sentry' => [
        'enabled' => env('SENTRY_ENABLED', false),
        'dsn' => env('SENTRY_DSN'),
        'environment' => env('SENTRY_ENVIRONMENT', env('APP_ENV', 'production')),
        'release' => env('SENTRY_RELEASE'),

        // Error tracking options
        'traces_sample_rate' => env('SENTRY_TRACES_SAMPLE_RATE', 0.1),
        'profiles_sample_rate' => env('SENTRY_PROFILES_SAMPLE_RATE', 0.1),

        // Breadcrumbs
        'breadcrumbs' => [
            'sql_queries' => env('SENTRY_BREADCRUMBS_SQL', true),
            'logs' => env('SENTRY_BREADCRUMBS_LOGS', true),
            'http_requests' => env('SENTRY_BREADCRUMBS_HTTP', true),
        ],

        // Ignore specific exceptions
        'ignored_exceptions' => [
            \Symfony\Component\HttpKernel\Exception\NotFoundHttpException::class,
            \Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException::class,
            \Illuminate\Auth\AuthenticationException::class,
            \Illuminate\Validation\ValidationException::class,
            \Illuminate\Database\Eloquent\ModelNotFoundException::class,
        ],

        // User feedback
        'user_feedback' => env('SENTRY_USER_FEEDBACK', true),

        // Performance monitoring
        'performance' => [
            'enabled' => env('SENTRY_PERFORMANCE_ENABLED', true),
            'spans' => [
                'db' => env('SENTRY_SPAN_DB', true),
                'view' => env('SENTRY_SPAN_VIEW', true),
                'queue' => env('SENTRY_SPAN_QUEUE', true),
                'cache' => env('SENTRY_SPAN_CACHE', true),
                'http' => env('SENTRY_SPAN_HTTP', true),
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Health Checks
    |--------------------------------------------------------------------------
    |
    | Configure health check endpoints for load balancers and monitoring.
    |
    */

    'health' => [
        'enabled' => env('HEALTH_CHECK_ENABLED', true),
        'path' => env('HEALTH_CHECK_PATH', '/up'),
        'detailed_path' => env('HEALTH_CHECK_DETAILED_PATH', '/health'),

        // Checks to perform
        'checks' => [
            'database' => env('HEALTH_CHECK_DATABASE', true),
            'cache' => env('HEALTH_CHECK_CACHE', true),
            'queue' => env('HEALTH_CHECK_QUEUE', true),
            'storage' => env('HEALTH_CHECK_STORAGE', true),
            'redis' => env('HEALTH_CHECK_REDIS', false),
            'disk_space' => env('HEALTH_CHECK_DISK', true),
        ],

        // Thresholds
        'thresholds' => [
            'disk_space_percent' => env('HEALTH_DISK_THRESHOLD', 90), // Alert if > 90%
            'queue_lag_seconds' => env('HEALTH_QUEUE_LAG_THRESHOLD', 300), // Alert if queue lag > 5 min
            'db_connection_ms' => env('HEALTH_DB_MS_THRESHOLD', 1000), // Alert if DB slow > 1s
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Queue Metrics
    |--------------------------------------------------------------------------
    |
    | Configure queue monitoring and metrics collection.
    |
    */

    'queue' => [
        'enabled' => env('QUEUE_METRICS_ENABLED', true),

        // Connections to monitor
        'connections' => array_filter(explode(',', env('QUEUE_METRICS_CONNECTIONS', 'database,redis'))),

        // Metrics to collect
        'metrics' => [
            'jobs_pending' => env('QUEUE_METRICS_PENDING', true),
            'jobs_processing' => env('QUEUE_METRICS_PROCESSING', true),
            'jobs_failed' => env('QUEUE_METRICS_FAILED', true),
            'jobs_completed' => env('QUEUE_METRICS_COMPLETED', true),
            'queue_lag' => env('QUEUE_METRICS_LAG', true),
            'throughput' => env('QUEUE_METRICS_THROUGHPUT', true),
        ],

        // Alert thresholds
        'alerts' => [
            'failed_jobs_threshold' => env('QUEUE_ALERT_FAILED_THRESHOLD', 10),
            'queue_lag_threshold' => env('QUEUE_ALERT_LAG_THRESHOLD', 300), // seconds
            'processing_time_threshold' => env('QUEUE_ALERT_PROCESSING_THRESHOLD', 60), // seconds
        ],

        // Retention
        'retention_days' => env('QUEUE_METRICS_RETENTION', 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | Application Metrics
    |--------------------------------------------------------------------------
    |
    | General application metrics collection.
    |
    */

    'metrics' => [
        'enabled' => env('APP_METRICS_ENABLED', true),

        // HTTP metrics
        'http' => [
            'enabled' => env('METRICS_HTTP_ENABLED', true),
            'sample_rate' => env('METRICS_HTTP_SAMPLE_RATE', 0.1),
        ],

        // Database metrics
        'database' => [
            'enabled' => env('METRICS_DB_ENABLED', true),
            'slow_query_threshold_ms' => env('METRICS_DB_SLOW_THRESHOLD', 500),
        ],

        // Cache metrics
        'cache' => [
            'enabled' => env('METRICS_CACHE_ENABLED', true),
        ],

        // Custom business metrics
        'business' => [
            'enabled' => env('METRICS_BUSINESS_ENABLED', true),
            'track' => [
                'user_registrations',
                'document_downloads',
                'search_queries',
                'contact_form_submissions',
                'newsletter_signups',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Logging
    |--------------------------------------------------------------------------
    |
    | Additional logging configuration for monitoring.
    |
    */

    'logging' => [
        'channels' => [
            'monitoring' => [
                'driver' => 'daily',
                'path' => storage_path('logs/monitoring.log'),
                'level' => env('MONITORING_LOG_LEVEL', 'info'),
                'days' => env('MONITORING_LOG_DAYS', 30),
                'permission' => 0644,
            ],
            'audit' => [
                'driver' => 'daily',
                'path' => storage_path('logs/audit.log'),
                'level' => 'info',
                'days' => 90,
                'permission' => 0644,
            ],
        ],
    ],

];