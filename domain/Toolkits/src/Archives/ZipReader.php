<?php

declare(strict_types=1);

namespace Domain\Toolkits\Archives;

use Domain\Toolkits\Archives\Contracts\ArchiveReader;
use Domain\Toolkits\Archives\Dto\ArchiveMember;
use Domain\Toolkits\Exceptions\ArchiveRefused;
use Generator;
use Override;
use ZipArchive;

/**
 * Reads a ZIP archive.
 */
final readonly class ZipReader implements ArchiveReader
{
    public function __construct(private StreamCopier $copier) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function members(string $path): array
    {
        $archive = self::open($path);

        try {
            return ArchiveMemberValidator::checked(self::filesOf($archive));
        } finally {
            $archive->close();
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function extract(string $path, string $member, string $destination): void
    {
        $archive = self::open($path);

        try {
            $source = $archive->getStream($member);

            if ($source === false) {
                throw ArchiveRefused::missing($member, $this->members($path));
            }

            $this->copier->copy($source, $destination);
        } finally {
            $archive->close();
        }
    }

    /**
     * The archive, opened to read.
     *
     * @param  string  $path
     * @return ZipArchive
     *
     * @throws ArchiveRefused
     */
    private static function open(string $path): ZipArchive
    {
        $archive = new ZipArchive();

        if ($archive->open($path, ZipArchive::RDONLY) !== true) {
            throw ArchiveRefused::unreadable();
        }

        return $archive;
    }

    /**
     * The files of the archive without its folders; an encrypted one is refused.
     *
     * @param  ZipArchive  $archive
     * @return Generator<int, ArchiveMember>
     *
     * @throws ArchiveRefused
     */
    private static function filesOf(ZipArchive $archive): Generator
    {
        for ($index = 0; $index < $archive->numFiles; $index++) {
            $entry = $archive->statIndex($index);

            if ($entry === false || $entry['encryption_method'] !== ZipArchive::EM_NONE) {
                throw ArchiveRefused::unreadable();
            }

            if (! str_ends_with($entry['name'], '/')) {
                yield ArchiveMember::from(['path' => $entry['name'], 'bytes' => $entry['size']]);
            }
        }
    }
}
