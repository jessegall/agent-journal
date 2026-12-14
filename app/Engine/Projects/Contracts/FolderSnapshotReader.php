<?php

declare(strict_types=1);

namespace App\Engine\Projects\Contracts;

use App\Engine\Projects\Dtos\FolderSnapshot;

/**
 * Reads what a folder or volume holds, without changing it.
 */
interface FolderSnapshotReader
{
    /**
     * The contents of the folder or volume Docker mounts under that name.
     */
    public function snapshotOf(string $source): FolderSnapshot;
}
