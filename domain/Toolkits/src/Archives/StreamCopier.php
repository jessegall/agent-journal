<?php

declare(strict_types=1);

namespace Domain\Toolkits\Archives;

use App\Engine\Files\JournalFilesystem;
use Domain\Toolkits\Exceptions\ArchiveRefused;

/**
 * Copies bytes from an open archive to a file, no more of them than one program may have.
 */
final readonly class StreamCopier
{
    private const int PROGRAM_BYTES_LIMIT = 500_000_000;

    public function __construct(private JournalFilesystem $files) {}

    /**
     * Copies the source to the destination; with a length, exactly that many bytes.
     *
     * @param  resource  $source
     * @param  string  $destination
     * @param  int|null  $length
     * @return void
     *
     * @throws ArchiveRefused
     */
    public function copy(mixed $source, string $destination, int|null $length = null): void
    {
        $written = $this->files->writeStream($destination, $source, $length ?? self::PROGRAM_BYTES_LIMIT + 1);
        $copied = $written->getOrThrow(ArchiveRefused::unreadable());

        if ($copied > self::PROGRAM_BYTES_LIMIT) {
            throw ArchiveRefused::tooLarge();
        }
    }
}
