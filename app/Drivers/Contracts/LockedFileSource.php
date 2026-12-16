<?php

declare(strict_types=1);

namespace App\Drivers\Contracts;

use App\Drivers\Dto\LockedFile;
use App\Drivers\Exceptions\LockedFileMismatch;

/**
 * Puts the files an agent image needs into its build folder, each checked against its lock.
 */
interface LockedFileSource
{
    /**
     * Writes the file at the path, unless a file with the locked digest lies there already; refuses bytes with another
     * digest and leaves nothing behind.
     *
     * @param  LockedFile  $file
     * @param  string  $path
     *
     * @throws LockedFileMismatch
     */
    public function fetch(LockedFile $file, string $path): void;
}
