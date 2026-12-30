<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Support;

use Illuminate\Filesystem\Filesystem;
use Override;
use Symfony\Component\Finder\SplFileInfo;

/**
 * A filesystem that counts the folders it walks.
 */
final class CountingFilesystem extends Filesystem
{
    public int $walks = 0;

    /**
     * {@inheritDoc}
     *
     * @return array<int, SplFileInfo>
     */
    #[Override]
    public function allFiles($directory, $hidden = false): array
    {
        $this->walks++;

        return parent::allFiles($directory, $hidden);
    }
}
