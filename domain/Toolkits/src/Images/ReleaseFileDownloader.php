<?php

declare(strict_types=1);

namespace Domain\Toolkits\Images;

use App\Drivers\Contracts\LockedFileSource;
use App\Drivers\Dto\LockedFile;
use App\Engine\Files\Contracts\TemporaryFolderSource;
use App\Engine\Files\Dto\TemporaryFolder;
use Domain\Toolkits\Archives\ArchiveReaderResolver;
use Domain\Toolkits\Archives\PublicFileDownloader;
use Domain\Toolkits\Dto\ReleaseFile;
use Domain\Toolkits\Exceptions\ReleaseFileRefused;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Override;

/**
 * Puts the release files of an install step into its build folder, each download checked against its digest: whole for
 * Docker to unpack, or the one file the step takes from it, checked against its own digest.
 */
final readonly class ReleaseFileDownloader implements TemporaryFolderSource
{
    /**
     * The folder of the storage a program is taken out of its download in.
     */
    private const string FOLDER = 'app/private/toolkits/downloads';

    private const int PROGRAM_MODE = 0755;

    public function __construct(
        private LockedFileSource $downloads,
        private PublicFileDownloader $publicDownloads,
        private ArchiveReaderResolver $readers,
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
     * Fetches the release file into the build folder.
     *
     * @param  ReleaseFile  $file
     * @param  string  $buildFolder
     *
     * @throws ReleaseFileRefused
     */
    public function fetch(ReleaseFile $file, string $buildFolder): void
    {
        $destination = "{$buildFolder}/{$file->target}";

        $this->files->ensureDirectoryExists(dirname($destination));

        foreach ($file->member as $member) {
            $this->fetchMember($file, $member, $destination);

            return;
        }

        $this->download($file, $destination);
    }

    /**
     * Takes one file out of a download and puts it at the destination, with the mode of a program.
     *
     * @param  ReleaseFile  $file
     * @param  string  $member
     * @param  string  $destination
     *
     * @throws ReleaseFileRefused
     */
    private function fetchMember(ReleaseFile $file, string $member, string $destination): void
    {
        $scratch = storage_path(self::FOLDER.'/'.Str::ulid());
        $archive = "{$scratch}/archive";

        try {
            $this->files->ensureDirectoryExists($scratch);

            $this->download($file, $archive);

            $this->readers->readerOf($archive)->extract($archive, $member, "{$scratch}/program");

            $digest = $this->files->hash("{$scratch}/program", 'sha256');

            if ($file->memberSha256->select($digest)->isEmpty()) {
                throw ReleaseFileRefused::digest($member);
            }

            $this->files->move("{$scratch}/program", $destination);

            $this->files->chmod($destination, self::PROGRAM_MODE);
        } finally {
            $this->files->deleteDirectory($scratch);
        }
    }

    /**
     * Writes the whole download to the path, its digest checked.
     */
    private function download(ReleaseFile $file, string $path): void
    {
        if ($file->isFromUser) {
            $this->publicDownloads->fetch($file->url, $file->sha256, $path);

            return;
        }

        $this->downloads->fetch(LockedFile::of($file->url, $file->target, 'sha256', $file->sha256), $path);
    }
}
