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
     * Has a folder of the actor that could not be made, made once more; nothing for any other folder.
     */
    public function prepareAgain(Actor $actor): void;

    /**
     * The actor's folder to read files in, without a start in it; none for an actor without one or one not ready.
     *
     * @param  Actor  $actor
     * @return Option<WorkingFolder>
     */
    public function readableFolderFor(Actor $actor): Option;

    /**
     * The key of the project the actor works in, whichever copy of it that is; none for an actor that works in
     * no project.
     *
     * @param  Actor  $actor
     * @return Option<string>
     */
    public function projectKeyFor(Actor $actor): Option;

    /**
     * Whether the actor works on the code of the repository at the address, however either address is written.
     */
    public function worksOnRepository(Actor $actor, string $address): bool;
}
