<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Support;

use App\Drivers\Contracts\LockedFileSource;
use App\Drivers\Dto\LockedFile;
use Illuminate\Filesystem\Filesystem;
use Override;

/**
 * Serves one archive from disk as every download.
 */
final readonly class ServedArchive implements LockedFileSource
{
    public function __construct(private Filesystem $files, private string $archive) {}

    #[Override]
    public function fetch(LockedFile $file, string $path): void
    {
        $this->files->copy($this->archive, $path);
    }
}
