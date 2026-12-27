<?php

declare(strict_types=1);

namespace Tests\Engine\Http;

use App\Engine\Http\Exceptions\StreamLimitExceeded;
use App\Engine\Http\PausedTransfer;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MockServer;

#[TestSubject(PausedTransfer::class)]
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

    public function test_a_small_body_that_unpacks_to_a_large_one_is_never_unpacked(): void
    {
        $server = MockServer::start(base_path('tests/Fixtures/Http/packed-server.php'), []);

        try {
            $transfer = PausedTransfer::start(
                Http::createPendingRequest(),
                static fn (PendingRequest $client): Response => $client->get($server->address()),
                1024 ** 2,
            );

            $body = implode('', iterator_to_array($transfer->pieces()));
        } finally {
            $server->stop();
        }

        $this->assertLessThan(100_000, strlen($body));
        $this->assertSame(32 * 1024 ** 2, strlen((string) gzdecode($body)));
    }

    /**
     * A transfer of a played server that gives the body.
     */
    private function transferOf(string $body, int $limit): PausedTransfer
    {
        $played = new MockHandler([new Psr7\Response(200, ['Content-Type' => 'text/plain'], $body)]);

        return PausedTransfer::start(
            Http::createPendingRequest()->setHandler($played),
            static fn (PendingRequest $client): Response => $client->get('https://git.example.com/pack'),
            $limit,
        );
    }
}
