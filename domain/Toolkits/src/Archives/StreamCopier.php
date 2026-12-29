<?php

declare(strict_types=1);

namespace Domain\Toolkits\Archives;

use App\Engine\Files\Contracts\JournalFilesystem;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Toolkits\Exceptions\ArchiveRefused;
use Illuminate\Container\Attributes\Scoped;

/**
 * Copies bytes from an open archive to a file, no more of them than one program may have.
 */
#[Scoped]
final readonly class StreamCopier
{
    private const int PROGRAM_BYTES_LIMIT = 500_000_000;

    public function __construct(private JournalFilesystem $files) {}

    /**
     * Copies the source to the destination, never more than a program may hold; with a length, exactly that many
     * bytes, refusing a length over the limit before it copies and a copy that came out short.
     *
     * @param  resource  $source
     * @param  string  $destination
     * @param  Option<int>  $length
     * @return void
     *
     * @throws ArchiveRefused
     */
    public function copy(mixed $source, string $destination, Option $length = new None()): void
    {
        $bytesLimit = $length->getOrElse(self::PROGRAM_BYTES_LIMIT + 1);

        if ($length->isDefined()) {
            self::assertWithinLimit($bytesLimit);
        }

        $written = $this->files->writeStream($destination, $source, $bytesLimit);
        $copied = $written->getOrThrow(ArchiveRefused::unreadable());

        self::assertWithinLimit($copied);

        if ($length->isDefined() && $copied !== $bytesLimit) {
            throw ArchiveRefused::unreadable();
        }
    }

    /**
     * Refuses a file that is larger than a program may be.
     */
    private static function assertWithinLimit(int $bytes): void
    {
        if ($bytes > self::PROGRAM_BYTES_LIMIT) {
            throw ArchiveRefused::tooLarge();
        }
    }
}
