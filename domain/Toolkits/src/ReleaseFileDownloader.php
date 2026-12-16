<?php

declare(strict_types=1);

namespace Domain\Toolkits;

use App\Drivers\Contracts\LockedFileSource;
use App\Drivers\Dto\LockedFile;
use Domain\Toolkits\Dto\ReleaseFile;
use Domain\Toolkits\Exceptions\ReleaseFileRefused;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use PharData;

/**
 * Puts the release files of an install step into its build folder, each download checked against its digest: whole for
 * Docker to unpack, or the one file the step takes from it, checked against its own digest.
 */
final readonly class ReleaseFileDownloader
{
    private const int PROGRAM_MODE = 0755;

    public function __construct(
        private LockedFileSource $downloads,
        private Filesystem $files,
    ) {}

    /**
     * Fetches the release file into the build folder.
     *
     * @throws ReleaseFileRefused
     */
    public function fetch(ReleaseFile $file, string $buildFolder): void
    {
        $destination = "{$buildFolder}/{$file->target}";
        $download = LockedFile::of($file->url, $file->target, 'sha256', $file->sha256);

        foreach ($file->member as $member) {
            $this->fetchMember($download, $member, $file->memberSha256, $destination);

            return;
        }

        $this->downloads->fetch($download, $destination);
    }

    /**
     * Takes one file out of a download and puts it at the destination, with the mode of a program.
     *
     * @throws ReleaseFileRefused
     */
    private function fetchMember(LockedFile $download, string $member, string $sha256, string $destination): void
    {
        $scratch = storage_path('app/private/toolkits/downloads/'.Str::ulid());
        $archive = "{$scratch}/download.tar.gz";

        try {
            $this->files->ensureDirectoryExists($scratch);
            $this->downloads->fetch($download, $archive);

            new PharData($archive)->extractTo($scratch, $member, true);

            $taken = $this->files->hash("{$scratch}/{$member}", 'sha256');

            if ($taken !== $sha256) {
                throw ReleaseFileRefused::digest($member);
            }

            $this->files->move("{$scratch}/{$member}", $destination);
            $this->files->chmod($destination, self::PROGRAM_MODE);
        } finally {
            $this->files->deleteDirectory($scratch);
        }
    }
}
