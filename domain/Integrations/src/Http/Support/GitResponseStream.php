<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Support;

use Domain\Integrations\Enums\GitRead;
use Illuminate\Http\Client\Response;
use Psr\Http\Message\StreamInterface;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * A Git answer passed on as it streams in, chunk by chunk, with only the headers the read itself names.
 *
 * @deprecated
 */
final readonly class GitResponseStream
{
    /**
     * How many bytes of the answer are passed on at a time.
     */
    private const int CHUNK_BYTES = 65536;

    public static function of(Response $upstream, GitRead $read): StreamedResponse
    {
        $stream = $upstream->toPsrResponse()->getBody();

        $headers = [
            'Content-Type' => $read->accepts(),
            'Cache-Control' => 'no-store',
        ];

        return new StreamedResponse(fn () => self::pass($stream), 200, $headers);
    }

    private static function pass(StreamInterface $body): void
    {
        while (! $body->eof()) {
            echo $body->read(self::CHUNK_BYTES);
            flush();
        }
    }
}
