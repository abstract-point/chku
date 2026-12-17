<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\TelegramSecretRedactor;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

final class TelegramService
{
    public function sendMessage(string $chatId, string $text, string $parseMode = 'MarkdownV2'): ?array
    {
        $token = config('telegram.bot_token');

        if (empty($token)) {
            throw new RuntimeException('TELEGRAM_BOT_TOKEN is not configured.');
        }

        $payload = [
            'chat_id' => $chatId,
            'text' => $text,
            'parse_mode' => $parseMode,
            'disable_web_page_preview' => true,
        ];

        $threadId = config('telegram.message_thread_id');
        if ($threadId !== null && $threadId !== '') {
            $payload['message_thread_id'] = (int) $threadId;
        }

        $request = Http::timeout(config('telegram.timeout', 10))
            ->retry(
                config('telegram.retry_times', 3),
                config('telegram.retry_sleep', 100),
            );

        $proxy = config('telegram.proxy');
        if (! empty($proxy)) {
            $request = $request->withOptions(['proxy' => $proxy]);
        }

        $apiBase = rtrim((string) config('telegram.api_base', 'https://api.telegram.org'), '/');

        try {
            $response = $request->post($apiBase . '/bot' . $token . '/sendMessage', $payload);
        } catch (\Throwable $e) {
            // HTTP client errors quote the request URL, which holds the token.
            // The original is not chained: Sentry would report its message too.
            throw new RuntimeException(TelegramSecretRedactor::redact($e->getMessage()));
        }

        if (! $response->successful()) {
            Log::error('Telegram API error', [
                'status' => $response->status(),
                'body' => TelegramSecretRedactor::redact($response->body()),
            ]);

            return null;
        }

        $data = $response->json();

        if (! ($data['ok'] ?? false)) {
            Log::error('Telegram API returned not ok', [
                'description' => $data['description'] ?? 'Unknown error',
            ]);

            return null;
        }

        return $data['result'] ?? null;
    }

    public function isEnabled(): bool
    {
        return config('telegram.enabled', false)
            && ! empty(config('telegram.bot_token'))
            && ! empty(config('telegram.chat_id'));
    }

    public function getChatId(): string
    {
        $chatId = config('telegram.chat_id');

        if (empty($chatId)) {
            throw new RuntimeException('TELEGRAM_CHAT_ID is not configured.');
        }

        return (string) $chatId;
    }
}
