<?php

declare(strict_types=1);

namespace App\Docker;

use App\Docker\Exceptions\DockerStreamFailed;
use App\Docker\Values\ExecFrame;
use App\Processes\Enums\OutputStream;

/**
 * Reads an attached exec's stream as Docker frames it without a terminal, a little at a time: each frame is an
 * eight-byte header, the stream's number and the payload's length, then the payload. A frame not yet whole is kept
 * until more bytes come, so a read never waits for one.
 */
final class ExecFrameDecoder
{
    private const int HEADER_BYTES = 8;

    private string $pending = '';

    public function __construct(private readonly string $execId) {}

    /**
     * The frames these bytes complete, in order; what is left of an unfinished frame waits for the next bytes.
     *
     * @return list<ExecFrame>
     *
     * @throws DockerStreamFailed
     */
    public function feed(string $bytes): array
    {
        $this->pending .= $bytes;
        $frames = [];

        while (strlen($this->pending) >= self::HEADER_BYTES) {
            [$stream, $length] = $this->headerOf($this->pending);

            if (strlen($this->pending) < self::HEADER_BYTES + $length) {
                break;
            }

            $frames[] = new ExecFrame($this->streamOf($stream), substr($this->pending, self::HEADER_BYTES, $length));
            $this->pending = substr($this->pending, self::HEADER_BYTES + $length);
        }

        return $frames;
    }

    /**
     * The stream ended: an unfinished frame left over means bytes were lost on the way.
     *
     * @throws DockerStreamFailed
     */
    public function finish(): void
    {
        if ($this->pending !== '') {
            throw DockerStreamFailed::prematureEnd($this->execId, $this->pending);
        }
    }

    /**
     * The stream number and payload length a frame's header holds.
     *
     * @return array{int, int}
     */
    private function headerOf(string $bytes): array
    {
        $header = unpack('Cstream/x3/Nlength', $bytes);

        if ($header === false) {
            throw DockerStreamFailed::prematureEnd($this->execId, $bytes);
        }

        return [
            (int) $header['stream'],
            (int) $header['length'],
        ];
    }

    private function streamOf(int $number): OutputStream
    {
        return match ($number) {
            1 => OutputStream::Stdout,
            2 => OutputStream::Stderr,
            default => throw DockerStreamFailed::invalidFrame($this->execId, $number),
        };
    }
}
