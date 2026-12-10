<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Support\Docker;

use App\Deprecated\Processes\Support\Docker\Dtos\ExecFrame;

/**
 * Collects the bytes read from an exec's attached output and gives back each whole frame Docker wrote, in order; a
 * frame may arrive over several reads and a read may hold several frames.
 *
 * @deprecated
 */
final class ExecFrameCollector
{
    /**
     * The bytes of a frame's header: the stream, three empty bytes, then the length of what follows.
     */
    private const int HEADER_BYTES = 8;

    private string $pending = '';

    /**
     * @return list<ExecFrame> the frames the bytes completed
     */
    public function add(string $bytes): array
    {
        $this->pending .= $bytes;
        $frames = [];

        while ($this->holdsWholeFrame()) {
            $frames[] = $this->takeFrame();
        }

        return $frames;
    }

    /**
     * Whether the bytes of an unfinished frame wait, so an output that ends now ended inside a frame.
     */
    public function hasPartialFrame(): bool
    {
        return $this->pending !== '';
    }

    private function holdsWholeFrame(): bool
    {
        return strlen($this->pending) >= self::HEADER_BYTES
            && strlen($this->pending) >= self::HEADER_BYTES + $this->payloadLength();
    }

    private function payloadLength(): int
    {
        /**
         * @var array{length: int} $fields
         */
        $fields = unpack('Nlength', $this->pending, 4);

        return $fields['length'];
    }

    private function takeFrame(): ExecFrame
    {
        $length = $this->payloadLength();
        $frame = new ExecFrame(ord($this->pending[0]), substr($this->pending, self::HEADER_BYTES, $length));
        $this->pending = substr($this->pending, self::HEADER_BYTES + $length);

        return $frame;
    }
}
