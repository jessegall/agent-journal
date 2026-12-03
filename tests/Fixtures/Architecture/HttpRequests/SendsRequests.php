<?php

declare(strict_types=1);

namespace Tests\Fixtures\Architecture\HttpRequests;

use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Requests sent inline in public methods, two in one method and a response held as an answer, beside a public method
 * that hands its request to a private method of its own.
 */
final readonly class SendsRequests
{
    public function __construct(private Factory $http) {}

    public function inlineRequest(): string
    {
        return $this->http->get('https://example.test/inline')->throw()->body();
    }

    public function heldAsAnswer(): int
    {
        $answer = $this->http->timeout(2)->post('https://example.test/answer')->throw();

        return $answer->status();
    }

    public function delegated(): int
    {
        $this->pingTwice();

        return $this->fetchStatus()->status();
    }

    private function fetchStatus(): Response
    {
        $response = $this->client()->get('https://example.test/status');

        return $response;
    }

    private function pingTwice(): void
    {
        Http::get('https://example.test/first');
        Http::timeout(2)->post('https://example.test/second');
    }

    private function client(): PendingRequest
    {
        return $this->http->baseUrl('https://example.test');
    }
}
