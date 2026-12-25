<?php

declare(strict_types=1);

namespace App\Engine\Http;

use App\Engine\Http\Exceptions\StreamLimitExceeded;
use Fiber;
use GuzzleHttp\Psr7\StreamDecoratorTrait;
use GuzzleHttp\Psr7\Utils;
use Override;
use Psr\Http\Message\StreamInterface;

/**
 * Hands each piece that is written to it to whoever runs the fiber it is written in, and keeps nothing. The fiber goes on
 * once that piece was dealt with.
 */
final class SuspendingStream implements StreamInterface
{
    use StreamDecoratorTrait;

    private readonly StreamInterface $stream;

    private int $length = 0;

    public function __construct(private readonly int $bytesLimit)
    {
        $this->stream = Utils::streamFor('');
    }

    /**
     * {@inheritDoc}
     *
     * @throws StreamLimitExceeded once more than the limit was written
     */
    #[Override]
    public function write(string $string): int
    {
        $this->length += strlen($string);

        if ($this->length > $this->bytesLimit) {
            throw StreamLimitExceeded::of($this->bytesLimit);
        }

        Fiber::suspend($string);

        return strlen($string);
    }
}
