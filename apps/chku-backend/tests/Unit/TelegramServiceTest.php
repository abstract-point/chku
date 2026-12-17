<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\TelegramService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TelegramServiceTest extends TestCase
{
    public function test_sends_message_with_configured_proxy(): void
    {
        Config::set('telegram.bot_token', 'test-token');
        Config::set('telegram.chat_id', '12345');
        Config::set('telegram.message_thread_id', null);
        Config::set('telegram.proxy', 'socks5h://127.0.0.1:1080');
        Config::set('telegram.timeout', 10);
        Config::set('telegram.retry_times', 1);
        Config::set('telegram.retry_sleep', 100);

        Http::fake([
            'https://api.telegram.org/*' => Http::response([
                'ok' => true,
                'result' => ['message_id' => 1],
            ]),
        ]);

        $result = app(TelegramService::class)->sendMessage('12345', 'Test message');

        $this->assertSame(['message_id' => 1], $result);
        Http::assertSent(fn ($request) => $request->url() === 'https://api.telegram.org/bottest-token/sendMessage'
            && $request['chat_id'] === '12345'
            && $request['text'] === 'Test message');
    }

    public function test_sends_message_through_configured_api_base(): void
    {
        Config::set('telegram.bot_token', 'test-token');
        Config::set('telegram.message_thread_id', null);
        Config::set('telegram.api_base', 'https://tg-relay.example.com/');
        Config::set('telegram.proxy', null);
        Config::set('telegram.retry_times', 1);

        Http::fake([
            'https://tg-relay.example.com/*' => Http::response([
                'ok' => true,
                'result' => ['message_id' => 2],
            ]),
        ]);

        $result = app(TelegramService::class)->sendMessage('12345', 'Relayed message');

        $this->assertSame(['message_id' => 2], $result);
        Http::assertSent(fn ($request) => $request->url() === 'https://tg-relay.example.com/bottest-token/sendMessage');
    }

    public function test_connection_error_does_not_reveal_token_or_relay_path(): void
    {
        $token = '1234567890:AAGZnKjYmS-odL98NRG1YrGCMtEVzZztoKQ';
        $relayPath = 'c726456e39dfa08f069f7aacf673e894';

        Config::set('telegram.bot_token', $token);
        Config::set('telegram.message_thread_id', null);
        Config::set('telegram.api_base', 'https://tg-relay.example.com/' . $relayPath);
        Config::set('telegram.proxy', null);
        Config::set('telegram.retry_times', 1);

        Http::fake(function ($request): never {
            throw new ConnectionException('cURL error 28: Connection timed out after 10002 milliseconds for ' . $request->url());
        });

        try {
            app(TelegramService::class)->sendMessage('12345', 'Test message');
            $this->fail('Expected the connection error to be rethrown.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('cURL error 28', $e->getMessage());
            $this->assertStringContainsString('https://tg-relay.example.com/[redacted]/bot[redacted]/sendMessage', $e->getMessage());
            $this->assertStringNotContainsString($token, $e->getMessage());
            $this->assertStringNotContainsString($relayPath, $e->getMessage());
            $this->assertNull($e->getPrevious());
        }
    }
}
