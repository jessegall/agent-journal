<?php

declare(strict_types=1);

namespace App\Engine\Projects\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Projects;
use App\Engine\Projects\Dto\WorkingFolder;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * The folder an actor works in: the one a domain gives it, otherwise its scratch folder.
 */
#[Scoped]
#[Bind(Projects\WorkingFolderReader::class)]
interface WorkingFolderReader
{
    /**
     * The actor's folder from the domain that gives one, or its scratch folder with nothing more mounted.
     */
    public function folderOf(Actor $actor): WorkingFolder;

    /**
     * Has a folder of the actor that could not be made, made once more.
     */
    public function prepareAgain(Actor $actor): void;

    /**
     * The folder on the server whose files the actor works on, to read them without a start; none for an actor that
     * works in its scratch folder or on a machine of its own.
     *
     * @param  Actor  $actor
     * @return Option<WorkingFolder>
     */
    public function readableFolderOf(Actor $actor): Option;

    /**
     * Whether a folder mounted in the actor's container from outside it is writable; its scratch folder is its own.
     */
    public function mountsWritableFolder(Actor $actor): bool;

    /**
     * The key of the project the actor works in; none for an actor that works in no project.
     *
     * @param  Actor  $actor
     * @return Option<string>
     */
    public function projectKeyOf(Actor $actor): Option;

    /**
     * Whether the actor works on the code of the repository at the address, however either address is written.
     */
    public function worksOnRepository(Actor $actor, string $address): bool;
}
