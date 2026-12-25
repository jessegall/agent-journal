<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Http\BoundedStream;
use App\Engine\Http\Exceptions\StreamLimitExceeded;
use App\Engine\Http\ExecutionLimit;
use App\Engine\Http\PausedTransfer;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Closure;
use Domain\Integrations\Dto\TransferSlot;
use Generator;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Psr\Http\Message\StreamInterface;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Passes a response of GitHub on to a container while it comes in, within a limit on its bytes and its time.
 */
final readonly class GithubResponseStream
{
    /**
     * The most seconds one request takes, as a fetch or a push of a large repository.
     */
    public const int SECONDS_LIMIT = 1800;

    /**
     * The most bytes of a response that are passed on.
     */
    public const int RESPONSE_LIMIT = 4 * 1024 ** 3;

    /**
     * The bytes that are read and passed on at once.
     */
    private const int CHUNK_LENGTH = 65536;

    /**
     * The response with its status, its type and the headers given; every other header of GitHub stays here.
     *
     * @param  Response  $response
     * @param  array<string, string>  $headers
     * @param  Option<TransferSlot>  $slot  the slot it keeps while it goes on
     * @return StreamedResponse
     */
    public function passOn(Response $response, array $headers = [], Option $slot = new None()): StreamedResponse
    {
        $body = new BoundedStream($response->toPsrResponse()->getBody(), self::RESPONSE_LIMIT);

        return $this->responseOf(self::piecesOf($body), $response->status(), [
            ...$headers,
            'Content-Type' => $response->header('Content-Type'),
        ], $slot);
    }

    /**
     * The response of a server whose transfer waits at its headers, passed on as it comes, with its type alone.
     */
    public function passOnTransfer(PausedTransfer $transfer, TransferSlot $slot): StreamedResponse
    {
        $headers = ['Content-Type' => $transfer->contentType()];

        return $this->responseOf($transfer->pieces(), $transfer->status(), $headers, new Some($slot));
    }

    /**
     * A response that sends each piece on as it comes.
     *
     * @param  Generator<int, string>  $pieces
     * @param  int  $status
     * @param  array<string, string>  $headers
     * @param  Option<TransferSlot>  $slot
     * @return StreamedResponse
     */
    private function responseOf(
        Generator $pieces,
        int $status,
        array $headers,
        Option $slot = new None(),
    ): StreamedResponse {
        return new StreamedResponse(fn () => $this->sendWithinLimit($pieces, $slot), $status, [
            ...$headers,
            'Cache-Control' => 'no-store',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    /**
     * Sends the pieces on in the time one transfer may take.
     *
     * @param  Generator<int, string>  $pieces
     * @param  Option<TransferSlot>  $slot
     */
    private function sendWithinLimit(Generator $pieces, Option $slot = new None()): void
    {
        $this->withinLimit(static fn () => self::send($pieces, $slot));
    }

    /**
     * Does the work with the time one transfer may take.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function withinLimit(Closure $work): mixed
    {
        return ExecutionLimit::during(self::SECONDS_LIMIT, $work);
    }

    /**
     * The bytes of the body in pieces, as they arrive; the body is closed with the last, or when nobody reads on.
     *
     * @param  StreamInterface  $body
     * @return Generator<int, string>
     */
    private static function piecesOf(StreamInterface $body): Generator
    {
        try {
            while (! $body->eof()) {
                yield $body->read(self::CHUNK_LENGTH);
            }
        } finally {
            $body->close();
        }
    }

    /**
     * Sends the pieces on, until the caller is gone. A response over the limit, or one its server broke off, ends
     * there, which the caller takes for a broken one.
     *
     * @param  Generator<int, string>  $pieces
     * @param  Option<TransferSlot>  $slot
     */
    private static function send(Generator $pieces, Option $slot = new None()): void
    {
        $stops = ignore_user_abort(true);

        try {
            foreach ($pieces as $piece) {
                echo $piece;

                flush();

                if (connection_aborted() === 1) {
                    return;
                }

                foreach ($slot as $held) {
                    $held->keep();
                }
            }
        } catch (StreamLimitExceeded|ConnectionException $broken) {
            report($broken);
        } finally {
            ignore_user_abort($stops === 1);
        }
    }
}
