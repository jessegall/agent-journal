<?php

declare(strict_types=1);

namespace App\Engine\Projects\Contracts;

/**
 * A domain that gives actors the folder they work in.
 */
interface WorkingFolderSourceProvider
{
    /**
     * The class that gives the folders.
     *
     * @return class-string<WorkingFolderSource>
     */
    public function workingFolderSource(): string;
}
