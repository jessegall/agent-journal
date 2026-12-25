<?php

declare(strict_types=1);

namespace Tests\Engine\Http;

use App\Engine\Http\Exceptions\StreamLimitExceeded;
use App\Engine\Http\PausedTransfer;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(PausedTransfer::class)]
final class PausedTransferTest extends EngineTestCase
{
    public function test_the_head_is_there_before_the_body_is_read(): void
    {
        $transfer = $this->transferOf('the-pack', 100);

        $this->assertSame(200, $transfer->status());
        $this->assertSame('text/plain', $transfer->contentType());
        $this->assertSame('the-pack', implode('', iterator_to_array($transfer->pieces())));
    }

    public function test_a_body_over_the_limit_is_refused(): void
    {
        $this->expectException(StreamLimitExceeded::class);

        iterator_to_array($this->transferOf('the-pack', 3)->pieces());
    }

    /**
     * A transfer of a played server that gives the body.
     */
    private function transferOf(string $body, int $limit): PausedTransfer
    {
        Http::fake(['*' => Http::response($body, 200, ['Content-Type' => 'text/plain'])]);

        return PausedTransfer::start(
            Http::createPendingRequest(),
            static fn (PendingRequest $client): Response => $client->get('https://git.example.com/pack'),
            $limit,
        );
    }
}
