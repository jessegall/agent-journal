<?php

declare(strict_types=1);

namespace App\Engine\Projects\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Projects\Dtos\WorkingFolder;
use PhpOption\Option;

/**
 * Gives the folder an actor works in, such as its folder in a project.
 */
interface WorkingFolderSource
{
    /**
     * The actor's folder; none for an actor without one, and a refusal for a folder that cannot be used now.
     *
     * @return Option<WorkingFolder>
     */
    public function folderFor(Actor $actor): Option;
}
