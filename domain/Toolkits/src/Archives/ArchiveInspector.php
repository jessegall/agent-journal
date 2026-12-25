<?php

declare(strict_types=1);

namespace Domain\Toolkits\Archives;

use App\Engine\Files\Contracts\TemporaryFolderSource;
use App\Engine\Files\Dto\TemporaryFolder;
use Domain\Toolkits\Data\ArchiveFileData;
use Domain\Toolkits\Exceptions\ArchiveRefused;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Override;

/**
 * Downloads a release archive and checks it: its bytes, that each program named is in it, and that it runs on the
 * platform. Nothing of it is run, and nothing but those programs is unpacked, for as long as the check takes.
 */
final readonly class ArchiveInspector implements TemporaryFolderSource
{
    /**
     * The folder of the storage an archive is unpacked in.
     */
    private const string FOLDER = 'app/private/toolkits/archives';

    public function __construct(
        private PublicFileDownloader $downloads,
        private ArchiveReaderResolver $readers,
        private ProgramArchitecture $architecture,
        private Filesystem $files,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function temporaryFolders(): array
    {
        return [TemporaryFolder::in(storage_path(self::FOLDER))];
    }

    /**
     * The programs, each with the digest of its file.
     *
     * @param  string  $url
     * @param  string  $sha256
     * @param  string  $platform
     * @param  list<ArchiveFileData>  $programs
     * @return list<ArchiveFileData>
     *
     * @throws ArchiveRefused
     */
    public function inspect(string $url, string $sha256, string $platform, array $programs): array
    {
        $scratch = storage_path(self::FOLDER.'/'.Str::ulid());
        $archive = "{$scratch}/archive";

        try {
            $this->downloads->fetch($url, $sha256, $archive);

            return $this->checkedIn($archive, $platform, $programs);
        } finally {
            $this->files->deleteDirectory($scratch);
        }
    }

    /**
     * The programs of the archive on this disk, each unpacked beside it, checked and given the digest of its file.
     *
     * @param  string  $archive
     * @param  string  $platform
     * @param  list<ArchiveFileData>  $programs
     * @return list<ArchiveFileData>
     *
     * @throws ArchiveRefused
     */
    private function checkedIn(string $archive, string $platform, array $programs): array
    {
        $reader = $this->readers->readerOf($archive);
        $members = $reader->members($archive);
        $checked = [];

        foreach ($programs as $index => $program) {
            $file = "{$archive}-program-{$index}";

            if (! array_any($members, static fn ($member): bool => $member->path === $program->member)) {
                throw ArchiveRefused::missing($program->member, $members);
            }

            $reader->extract($archive, $program->member, $file);

            $this->architecture->assertRunsOn($platform, $file, $program->member);

            $checked[] = $program->withDigest((string) $this->files->hash($file, 'sha256'));
        }

        return $checked;
    }
}
