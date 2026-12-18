<?php

declare(strict_types=1);

namespace App\Engine\Projects\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Projects\Dto\WorkingFolder;

/**
 * Gives the folder an actor works in, such as its folder in a project.
 */
interface WorkingFolderSource
{
    /**
     * The actor's folder; none for an actor without one, and a refusal for a folder that cannot be used now.
     *
     * @param  Actor  $actor
     * @return Option<WorkingFolder>
     */
    public function folderFor(Actor $actor): Option;

    /**
     * The actor's folder to read files in, without a start in it; none for an actor without one or one not ready.
     *
     * @param  Actor  $actor
     * @return Option<WorkingFolder>
     */
    public function readableFolderFor(Actor $actor): Option;
}
