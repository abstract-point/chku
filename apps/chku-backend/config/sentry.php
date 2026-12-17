<?php

/*
 * Error tracking through the Sentry SDK. Production sends events to the
 * owner's self-hosted Rustrak (Sentry-compatible) over the tailnet; the DSN
 * lives only in the server's .env. Without a DSN nothing is sent, so local
 * development and tests stay silent.
 *
 * Keys not set here come from vendor/sentry/sentry-laravel/config/sentry.php
 * (the package merges the top level only).
 *
 * Club data carries member names, e-mail addresses and reviews, so events carry
 * no default PII, no request bodies and no SQL bindings.
 */
return [

    'dsn' => env('SENTRY_LARAVEL_DSN'),

    // The deployed commit; `make prod` sets it from git.
    'release' => env('SENTRY_RELEASE') ?: null,

    // Empty uses APP_ENV.
    'environment' => env('SENTRY_ENVIRONMENT') ?: null,

    // Performance tracing stays off until a sample rate is set; an empty
    // value in .env must not turn into 0.0, which would enable tracing.
    'traces_sample_rate' => is_numeric(env('SENTRY_TRACES_SAMPLE_RATE')) ? (float) env('SENTRY_TRACES_SAMPLE_RATE') : null,
    'profiles_sample_rate' => null,

    'send_default_pii' => false,
    'max_request_body_size' => 'never',

    // HTTP client breadcrumbs quote request URLs, and Telegram Bot API URLs
    // carry the bot token and the relay's secret path.
    'before_breadcrumb' => [App\Support\TelegramSecretRedactor::class, 'beforeBreadcrumb'],

    'enable_logs' => false,
    'enable_metrics' => false,

    // An unreachable tracker must not hold up a request for long, but the
    // connect timeout must outlast one lost SYN (Linux resends after 1 s; a
    // relayed tailnet path showed exactly that).
    'http_connect_timeout' => 2,
    'http_timeout' => 3,

];
