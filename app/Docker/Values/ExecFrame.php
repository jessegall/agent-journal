<?php

declare(strict_types=1);

namespace App\Docker\Values;

use Psr\Http\Message\StreamInterface;

/**
 * One frame of an attached exec's output: which stream it came from (1 out, 2 error) and its bytes.
 */
final readonly class ExecFrame
{
    /**
     * The bytes of a frame's header: the stream, three empty bytes, then the length of what follows.
     */
    private const int HEADER_BYTES = 8;

    public function __construct(public int $stream, public string $bytes) {}

    /**
     * The next frame of the stream, or null once the stream ended.
     */
    public static function readFrom(StreamInterface $output): self|null
    {
        $header = self::readExactly($output, self::HEADER_BYTES);

        if (strlen($header) < self::HEADER_BYTES) {
            return null;
        }

        /**
         * @var array{stream: int, length: int} $fields
         */
        $fields = unpack('Cstream/x3/Nlength', $header);

        return new self($fields['stream'], self::readExactly($output, $fields['length']));
    }

    private static function readExactly(StreamInterface $output, int $length): string
    {
        $bytes = '';

        while (strlen($bytes) < $length && ! $output->eof()) {
            $bytes .= $output->read($length - strlen($bytes));
        }

        return $bytes;
    }
}
