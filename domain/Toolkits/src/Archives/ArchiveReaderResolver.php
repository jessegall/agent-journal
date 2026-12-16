<?php

declare(strict_types=1);

namespace Domain\Toolkits\Archives;

use Domain\Toolkits\Archives\Contracts\ArchiveReader;
use Domain\Toolkits\Exceptions\ArchiveRefused;

/**
 * Finds the reader of a release archive by its first bytes, whatever the link called it.
 */
final readonly class ArchiveReaderResolver
{
    private const string ZIP_START = "PK\x03\x04";

    private const string GZIP_START = "\x1f\x8b";

    /**
     * The reader of the archive at the path; refused for any other file.
     *
     * @throws ArchiveRefused
     */
    public function readerOf(string $path): ArchiveReader
    {
        $start = FileStart::read($path, strlen(self::ZIP_START));

        return match (true) {
            $start === self::ZIP_START => new ZipReader(),
            str_starts_with($start, self::GZIP_START) => new TarReader(),
            default => throw ArchiveRefused::unreadable(),
        };
    }
}
