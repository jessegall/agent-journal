<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Http\BoundedStream;
use App\Engine\Http\Exceptions\StreamLimitExceeded;
use Closure;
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
    private const int RESPONSE_LIMIT = 4 * 1024 ** 3;

    /**
     * The bytes that are read and passed on at once.
     */
    private const int CHUNK_LENGTH = 65536;

    /**
     * The response with its status, its type and the headers given; every other header of GitHub stays here.
     *
     * @param  Response  $response
     * @param  array<string, string>  $headers
     * @return StreamedResponse
     */
    public function passOn(Response $response, array $headers = []): StreamedResponse
    {
        $body = new BoundedStream($response->toPsrResponse()->getBody(), self::RESPONSE_LIMIT);

        return new StreamedResponse(fn () => $this->withinLimit(static fn () => self::send($body)), $response->status(), [
            ...$headers,
            'Content-Type' => $response->header('Content-Type'),
            'Cache-Control' => 'no-store',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    /**
     * Does the work with the time one request may take, and gives the worker its own limit back.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function withinLimit(Closure $work): mixed
    {
        $limit = (int) ini_get('max_execution_time');

        set_time_limit(self::SECONDS_LIMIT);

        try {
            return $work();
        } finally {
            set_time_limit($limit);
        }
    }

    /**
     * Sends GitHub's bytes on as they arrive. A response over the limit ends there, which the caller takes for a broken one.
     */
    private static function send(StreamInterface $body): void
    {
        try {
            while (! $body->eof()) {
                echo $body->read(self::CHUNK_LENGTH);

                flush();
            }
        } catch (StreamLimitExceeded $exceeded) {
            report($exceeded);
        } finally {
            $body->close();
        }
    }
}
