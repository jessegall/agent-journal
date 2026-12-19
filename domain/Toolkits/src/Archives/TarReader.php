<?php

declare(strict_types=1);

namespace Domain\Toolkits\Archives;

use App\Engine\Files\Contracts\JournalFilesystem;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Toolkits\Archives\Contracts\ArchiveReader;
use Domain\Toolkits\Archives\Dto\ArchiveMember;
use Domain\Toolkits\Archives\Dto\TarHeader;
use Domain\Toolkits\Exceptions\ArchiveRefused;
use Generator;
use Override;

/**
 * Reads a tar archive packed with gzip, one block after another, so nothing is unpacked to disk but the file requested.
 */
final readonly class TarReader implements ArchiveReader
{
    public function __construct(
        private JournalFilesystem $files,
        private StreamCopier $copier,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function members(string $path): array
    {
        $archive = $this->open($path);

        try {
            return ArchiveMemberValidator::checked(self::filesOf($archive));
        } finally {
            gzclose($archive);
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function extract(string $path, string $member, string $destination): void
    {
        $archive = $this->open($path);

        try {
            foreach (self::headersOf($archive) as $header) {
                if ($header->isFile() && $header->path === $member) {
                    $this->copier->copy($archive, $destination, Option::fromValue($header->bytes));

                    return;
                }
            }
        } finally {
            gzclose($archive);
        }

        throw ArchiveRefused::missing($member, $this->members($path));
    }

    /**
     * The archive, opened to read.
     *
     * @param  string  $path
     * @return resource
     *
     * @throws ArchiveRefused
     */
    private function open(string $path): mixed
    {
        return $this->files->openCompressed($path)->getOrThrow(ArchiveRefused::unreadable());
    }

    /**
     * The files of the archive, without its folders and links.
     *
     * @param  resource  $archive
     * @return Generator<int, ArchiveMember>
     *
     * @throws ArchiveRefused
     */
    private static function filesOf(mixed $archive): Generator
    {
        foreach (self::headersOf($archive) as $header) {
            if ($header->isFile()) {
                yield new ArchiveMember($header->path, $header->bytes);
            }
        }
    }

    /**
     * The header of each entry, the archive standing at the entry's bytes while one is looked at; a long path that an
     * entry of its own gives is put on the entry after it.
     *
     * @param  resource  $archive
     * @return Generator<int, TarHeader>
     *
     * @throws ArchiveRefused
     */
    private static function headersOf(mixed $archive): Generator
    {
        $longPath = new None();

        while (! gzeof($archive)) {
            $block = (string) gzread($archive, TarHeader::BLOCK_BYTES);

            if (Option::fromValue(trim($block, "\0"))->isEmpty()) {
                return;
            }

            $header = TarHeader::fromBlock($block, $longPath);
            $start = gztell($archive);

            if ($header->namesNext()) {
                $longPath = $header->pathIn((string) gzread($archive, $header->bytes));
            } else {
                $longPath = new None();

                yield $header;
            }

            gzseek($archive, $start + $header->paddedBytes());
        }
    }
}
