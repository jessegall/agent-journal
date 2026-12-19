<?php

declare(strict_types=1);

namespace Domain\Toolkits\Archives;

use App\Engine\Files\Contracts\JournalFilesystem;
use Domain\Toolkits\Archives\Contracts\ArchiveReader;
use Domain\Toolkits\Exceptions\ArchiveRefused;

/**
 * Finds the reader of a release archive by its first bytes, whatever the link called it.
 */
final readonly class ArchiveReaderResolver
{
    /**
     * The zip start.
     */
    private const string ZIP_START = "PK\x03\x04";

    /**
     * The gzip start.
     */
    private const string GZIP_START = "\x1f\x8b";

    public function __construct(
        private JournalFilesystem $files,
        private StreamCopier $copier,
    ) {}

    /**
     * The reader of the archive at the path; refused for any other file.
     *
     * @param  string  $path
     * @return ArchiveReader
     *
     * @throws ArchiveRefused
     */
    public function readerOf(string $path): ArchiveReader
    {
        $start = $this->files->startOf($path, strlen(self::ZIP_START));

        return match (true) {
            $start === self::ZIP_START => new ZipReader($this->copier),
            str_starts_with($start, self::GZIP_START) => new TarReader($this->files, $this->copier),
            default => throw ArchiveRefused::unreadable(),
        };
    }
}
