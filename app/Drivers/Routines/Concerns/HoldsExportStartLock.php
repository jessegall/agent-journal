<?php

declare(strict_types=1);

namespace App\Drivers\Routines\Concerns;

use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\RootFolder;
use Closure;

/**
 * Runs a container start's work under the shared lock on project exports, so an export cannot change while a start
 * reads its mounts.
 *
 * @property-read \App\Support\Files\Contracts\FileService $files
 */
trait HoldsExportStartLock
{
    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    private function withExportLock(Closure $work): mixed
    {
        $lock = FilePath::in(RootFolder::Project, 'project-exports/start.lock');

        return $this->files->sharedLocked($lock, $work);
    }
}
