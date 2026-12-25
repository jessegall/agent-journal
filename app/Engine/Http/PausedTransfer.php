<?php

declare(strict_types=1);

namespace App\Engine\Http;

use App\Engine\Http\Exceptions\StreamLimitExceeded;
use Closure;
use Fiber;
use Generator;
use GuzzleHttp\Psr7\FnStream;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamInterface;

/**
 * A request that waits once the headers of its response are in, so they can be judged before the body is read piece by
 * piece. Nothing of the body is kept, also over a connection that is tied to one checked address, and the transfer ends
 * with whoever let go of it. The request runs in a fiber, which itself never writes output: the web server cannot take
 * that from a fiber.
 */
final class PausedTransfer
{
    /**
     * @param  Fiber<null, null, Response, ResponseInterface|string>  $request
     * @param  ResponseInterface  $head
     * @param  list<string>  $firstPieces  what came before the headers were read
     */
    private function __construct(
        private readonly Fiber $request,
        private readonly ResponseInterface $head,
        private readonly array $firstPieces,
    ) {}

    /**
     * Sends the request and waits for the headers of the response.
     *
     * @param  PendingRequest  $client
     * @param  Closure(PendingRequest): Response  $send
     * @param  int  $bytesLimit  the most bytes of the body
     * @return self
     */
    public static function start(PendingRequest $client, Closure $send, int $bytesLimit): self
    {
        $waiting = $client->withOptions([
            'sink' => self::sinkOf($bytesLimit),
            'on_headers' => static function (ResponseInterface $head): void {
                Fiber::suspend($head);
            },
        ]);

        $request = new Fiber(static fn (): Response => $send($waiting));
        $pieces = [];

        for ($next = $request->start(); ! $request->isTerminated(); $next = $request->resume()) {
            if ($next instanceof ResponseInterface) {
                return new self($request, $next, $pieces);
            }

            $pieces[] = $next;
        }

        $response = $request->getReturn();

        return new self($request, $response->toPsrResponse(), $pieces === [] ? [$response->body()] : $pieces);
    }

    /**
     * What the body is written to: it hands each piece to whoever runs the fiber and keeps nothing, and is refused once
     * there is more than the limit.
     */
    private static function sinkOf(int $bytesLimit): StreamInterface
    {
        $length = 0;

        return FnStream::decorate(Utils::streamFor(''), [
            'write' => static function (string $piece) use (&$length, $bytesLimit): int {
                $length += strlen($piece);

                if ($length > $bytesLimit) {
                    throw StreamLimitExceeded::of($bytesLimit);
                }

                Fiber::suspend($piece);

                return strlen($piece);
            },
        ]);
    }

    /**
     * The status of the response.
     */
    public function status(): int
    {
        return $this->head->getStatusCode();
    }

    /**
     * What kind of content the response holds; empty when it does not say.
     */
    public function contentType(): string
    {
        return $this->head->getHeaderLine('Content-Type');
    }

    /**
     * Each piece of the body as it comes.
     *
     * @return Generator<int, string>
     */
    public function pieces(): Generator
    {
        yield from $this->firstPieces;

        while ($this->request->isSuspended()) {
            $piece = $this->request->resume();

            if (is_string($piece)) {
                yield $piece;
            }
        }
    }
}
