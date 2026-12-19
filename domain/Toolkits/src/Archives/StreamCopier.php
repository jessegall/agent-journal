<?php

declare(strict_types=1);

namespace Domain\Toolkits\Archives;

use App\Engine\Files\Contracts\JournalFilesystem;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Toolkits\Exceptions\ArchiveRefused;

/**
 * Copies bytes from an open archive to a file, no more of them than one program may have.
 */
final readonly class StreamCopier
{
    /**
     * The program bytes limit.
     */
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
        if ($length->isDefined() && $length->get() > self::PROGRAM_BYTES_LIMIT) {
            throw ArchiveRefused::tooLarge();
        }

        $written = $this->files->writeStream($destination, $source, $length->getOrCall(static fn () => self::PROGRAM_BYTES_LIMIT + 1));
        $copied = $written->getOrThrow(ArchiveRefused::unreadable());

        if ($copied > self::PROGRAM_BYTES_LIMIT) {
            throw ArchiveRefused::tooLarge();
        }

        if ($length->isDefined() && $copied !== $length->get()) {
            throw ArchiveRefused::unreadable();
        }
    }
}
