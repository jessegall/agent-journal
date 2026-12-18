<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Contracts\LockedFileSource;
use App\Drivers\Dto\LockedFile;
use App\Drivers\Exceptions\LockedFileMismatch;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Client\Factory;
use Override;

/**
 * Downloads the files an agent image needs from the addresses their locks name, and keeps only bytes with the locked
 * digest.
 */
final readonly class LockedFileDownloader implements LockedFileSource
{
    /**
     * The longest one download may take: the native program of a driver is some hundred megabytes.
     */
    private const int DOWNLOAD_SECONDS_LIMIT = 900;

    public function __construct(private Factory $http, private Filesystem $files) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fetch(LockedFile $file, string $path): void
    {
        if ($this->holds($file, $path)) {
            return;
        }

        $this->files->ensureDirectoryExists(dirname($path));

        $this->download($file, $path);

        if ($this->holds($file, $path)) {
            return;
        }

        $this->files->delete($path);

        throw LockedFileMismatch::of($file->url);
    }

    /**
     * Writes what the file's address answers to the path.
     */
    private function download(LockedFile $file, string $path): void
    {
        $this->http->timeout(self::DOWNLOAD_SECONDS_LIMIT)->sink($path)->get($file->url)->throw();
    }

    /**
     * Whether a file with the locked digest lies at the path.
     *
     * @param  LockedFile  $file
     * @param  string  $path
     * @return bool
     *
     * @phpstan-impure
     */
    private function holds(LockedFile $file, string $path): bool
    {
        if (! $this->files->exists($path)) {
            return false;
        }

        $digest = $this->files->hash($path, $file->algorithm);

        return $digest !== false && $file->hasDigest($digest);
    }
}
