<?php

declare(strict_types=1);

namespace App\Engine\Docker\Support;

use GuzzleHttp\Psr7\StreamDecoratorTrait;
use Override;
use Psr\Http\Message\StreamInterface;

/**
 * A stream that takes no more than a number of bytes: a write past it is taken in part, which ends the transfer.
 */
final class BoundedSink implements StreamInterface
{
    use StreamDecoratorTrait;

    private int $written = 0;

    public function __construct(
        private StreamInterface $stream,
        private readonly int $mostBytes,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function write($string): int
    {
        $room = $this->mostBytes - $this->written;

        if ($room <= 0) {
            return 0;
        }

        $taken = substr($string, 0, $room);

        $this->written += strlen($taken);

        return $this->stream->write($taken);
    }
}
