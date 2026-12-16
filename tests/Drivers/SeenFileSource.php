<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\Contracts\LockedFileSource;
use App\Drivers\Dto\LockedFile;
use Override;

/**
 * Stands in for the downloads of an agent image's locked files: keeps each file it was asked for and writes none, as
 * the stand-in Docker builds nothing from them.
 */
final class SeenFileSource implements LockedFileSource
{
    /**
     * The files asked for, by the path in the build folder.
     *
     * @var array<string, LockedFile>
     */
    public array $fetched = [];

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fetch(LockedFile $file, string $path): void
    {
        $this->fetched[$file->path] = $file;
    }
}
