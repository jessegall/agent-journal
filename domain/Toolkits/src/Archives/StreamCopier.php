<?php

declare(strict_types=1);

namespace Domain\Toolkits\Archives;

use Domain\Toolkits\Exceptions\ArchiveRefused;

/**
 * Copies bytes from an open archive to a file, no more of them than one program may have.
 */
final class StreamCopier
{
    private const int PROGRAM_BYTES_LIMIT = 500_000_000;

    /**
     * Copies the source to the destination and closes both; with a length, exactly that many bytes.
     *
     * @param  resource  $source
     * @param  string  $destination
     * @param  int|null  $length
     * @return void
     *
     * @throws ArchiveRefused
     */
    public static function copy(mixed $source, string $destination, int|null $length = null): void
    {
        $target = fopen($destination, 'wb');

        if ($target === false) {
            throw ArchiveRefused::unreadable();
        }

        $copied = stream_copy_to_stream($source, $target, $length ?? self::PROGRAM_BYTES_LIMIT + 1);

        fclose($target);

        if ($copied === false || $copied > self::PROGRAM_BYTES_LIMIT) {
            throw ArchiveRefused::tooLarge();
        }
    }
}
