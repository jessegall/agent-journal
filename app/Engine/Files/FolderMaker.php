<?php

declare(strict_types=1);

namespace App\Engine\Files;

use Illuminate\Contracts\Filesystem\Filesystem;
use League\Flysystem\UnableToCreateDirectory;

/**
 * Makes a folder on a disk that several agents may start with at the same moment.
 */
final readonly class FolderMaker
{
    /**
     * Makes the folder; one that another made in the meantime is as good.
     *
     * @param  Filesystem  $disk
     * @param  string  $folder
     *
     * @throws UnableToCreateDirectory
     */
    public function make(Filesystem $disk, string $folder): void
    {
        try {
            $disk->makeDirectory($folder);
        } catch (UnableToCreateDirectory $failure) {
            if (! in_array($folder, $disk->directories(dirname($folder)), true)) {
                throw $failure;
            }
        }
    }
}
