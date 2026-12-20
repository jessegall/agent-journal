<?php

declare(strict_types=1);

namespace App\Engine\Http;

use App\Engine\Http\Exceptions\StreamLimitExceeded;
use GuzzleHttp\Psr7\StreamDecoratorTrait;
use Override;
use Psr\Http\Message\StreamInterface;

/**
 * A stream that gives at most a number of bytes and refuses to give one more, so nothing longer is taken for whole.
 */
final class BoundedStream implements StreamInterface
{
    use StreamDecoratorTrait;

    /**
     * The bytes read until now.
     */
    private int $readBytes = 0;

    public function __construct(
        private readonly StreamInterface $stream,
        private readonly int $bytesLimit,
    ) {}

    /**
     * The next bytes; refused once the stream holds more than the limit.
     *
     * @param  int  $length
     * @return string
     *
     * @throws StreamLimitExceeded
     */
    #[Override]
    public function read($length): string
    {
        $bytes = $this->stream->read(min($length, $this->bytesLimit - $this->readBytes + 1));

        $this->readBytes += strlen($bytes);

        if ($this->readBytes > $this->bytesLimit) {
            throw StreamLimitExceeded::of($this->bytesLimit);
        }

        return $bytes;
    }
}
