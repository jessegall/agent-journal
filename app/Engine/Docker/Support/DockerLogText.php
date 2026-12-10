<?php

declare(strict_types=1);

namespace App\Engine\Docker\Support;

/**
 * The text of a container's log as Docker sends it: a container without a terminal sends its output in frames, each
 * an eight-byte header (the stream, three zero bytes, the length) before its bytes; a terminal's log comes plain.
 *
 * @deprecated
 */
final readonly class DockerLogText
{
    private const int HEADER_BYTES = 8;

    public static function of(string $body): string
    {
        if (! self::startsWithFrame($body)) {
            return $body;
        }

        return self::readFrames($body);
    }

    private static function startsWithFrame(string $body): bool
    {
        return strlen($body) >= self::HEADER_BYTES
            && in_array($body[0], ["\x00", "\x01", "\x02"], true)
            && substr($body, 1, 3) === "\x00\x00\x00";
    }

    private static function readFrames(string $body): string
    {
        $text = '';
        $offset = 0;

        while (strlen($body) - $offset >= self::HEADER_BYTES) {
            $header = substr($body, $offset, self::HEADER_BYTES);
            $lengths = unpack('N', substr($header, 4, 4));

            if ($lengths === false) {
                break;
            }

            $length = $lengths[1];
            $text .= substr($body, $offset + self::HEADER_BYTES, $length);
            $offset += self::HEADER_BYTES + $length;
        }

        return $text;
    }
}
