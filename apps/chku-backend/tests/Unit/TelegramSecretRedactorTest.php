<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\TelegramSecretRedactor;
use Illuminate\Support\Facades\Config;
use Sentry\Breadcrumb;
use Tests\TestCase;

class TelegramSecretRedactorTest extends TestCase
{
    public function test_redacts_token_pattern_even_without_configured_token(): void
    {
        Config::set('telegram.bot_token', null);
        Config::set('telegram.api_base', 'https://api.telegram.org');

        $this->assertSame(
            'failed for https://api.telegram.org/bot[redacted]/sendMessage',
            TelegramSecretRedactor::redact('failed for https://api.telegram.org/bot1234567890:AAGZnKjYmS-odL98NRG1YrGCMtEVzZztoKQ/sendMessage'),
        );
    }

    public function test_keeps_short_relay_paths(): void
    {
        Config::set('telegram.bot_token', 'secret-token');
        Config::set('telegram.api_base', 'https://relay.example.com/api');

        $this->assertSame(
            'https://relay.example.com/api/bot[redacted]/sendMessage',
            TelegramSecretRedactor::redact('https://relay.example.com/api/botsecret-token/sendMessage'),
        );
    }

    public function test_redacts_breadcrumb_message_and_metadata(): void
    {
        Config::set('telegram.bot_token', 'secret-token');
        Config::set('telegram.api_base', 'https://relay.example.com/c726456e39dfa08f069f7aacf673e894');

        $url = 'https://relay.example.com/c726456e39dfa08f069f7aacf673e894/botsecret-token/sendMessage';
        $breadcrumb = new Breadcrumb(
            Breadcrumb::LEVEL_ERROR,
            Breadcrumb::TYPE_HTTP,
            'http',
            'POST ' . $url,
            ['url' => $url, 'http.request.method' => 'POST', 'nested' => ['url.full' => $url], 'status' => 504],
        );

        $redacted = TelegramSecretRedactor::beforeBreadcrumb($breadcrumb);
        $expected = 'https://relay.example.com/[redacted]/bot[redacted]/sendMessage';

        $this->assertSame('POST ' . $expected, $redacted->getMessage());
        $this->assertSame([
            'url' => $expected,
            'http.request.method' => 'POST',
            'nested' => ['url.full' => $expected],
            'status' => 504,
        ], $redacted->getMetadata());
    }
}
