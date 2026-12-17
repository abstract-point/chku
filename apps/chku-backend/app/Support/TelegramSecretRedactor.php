<?php

declare(strict_types=1);

namespace App\Support;

use Sentry\Breadcrumb;

/**
 * Bot API URLs carry the bot token in their path (/bot<token>/sendMessage),
 * and a relay base URL carries its own secret path. HTTP client errors and
 * Sentry breadcrumbs quote the full URL, so both are stripped before such
 * text is stored in notification_logs, written to the log or sent to Sentry.
 */
final class TelegramSecretRedactor
{
    public const REPLACEMENT = '[redacted]';

    // Bot tokens look like 123456789:AA... (digits, a colon, then base64url).
    private const TOKEN_PATTERN = '/\d{5,}:[A-Za-z0-9_-]{20,}/';

    public static function redact(string $text): string
    {
        $secrets = [];

        $token = (string) config('telegram.bot_token', '');
        if ($token !== '') {
            $secrets[] = $token;
        }

        // A short path such as /api is a route, not a secret.
        $relayPath = trim((string) parse_url((string) config('telegram.api_base', ''), PHP_URL_PATH), '/');
        if (strlen($relayPath) >= 16) {
            $secrets[] = $relayPath;
        }

        if ($secrets !== []) {
            $text = str_replace($secrets, self::REPLACEMENT, $text);
        }

        return (string) preg_replace(self::TOKEN_PATTERN, self::REPLACEMENT, $text);
    }

    /**
     * Sentry `before_breadcrumb` callback, referenced from config/sentry.php as
     * a [class, method] pair so that `php artisan optimize` can cache it.
     */
    public static function beforeBreadcrumb(Breadcrumb $breadcrumb): Breadcrumb
    {
        $message = $breadcrumb->getMessage();
        if ($message !== null) {
            $breadcrumb = $breadcrumb->withMessage(self::redact($message));
        }

        foreach ($breadcrumb->getMetadata() as $name => $value) {
            $breadcrumb = $breadcrumb->withMetadata((string) $name, self::redactValue($value));
        }

        return $breadcrumb;
    }

    private static function redactValue(mixed $value): mixed
    {
        if (is_string($value)) {
            return self::redact($value);
        }

        if (is_array($value)) {
            return array_map(self::redactValue(...), $value);
        }

        return $value;
    }
}
