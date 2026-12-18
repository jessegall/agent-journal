<?php

declare(strict_types=1);

namespace App\Engine\Projects\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Projects\Exceptions\CheckoutFileRefused;

/**
 * Reads the files of the folder an actor works in on the server, as they are there, never outside that folder.
 */
interface CheckoutFileReader
{
    /**
     * One file by its path in the actor's folder; none when it does not exist or the actor has no folder on the server.
     *
     * @param  Actor  $actor
     * @param  string  $path
     * @return Option<string>
     *
     * @throws CheckoutFileRefused when the file is too large or its path leads out of the folder
     */
    public function read(Actor $actor, string $path): Option;

    /**
     * One file another instruction file imports, read as read() does but refused when it is private by its real path:
     * one of the program's private files, the journal's folder or a file Git ignores.
     *
     * @param  Actor  $actor
     * @param  string  $path
     * @param  list<string>  $privateFiles  the names of the program's files of one person
     * @return Option<string>
     *
     * @throws CheckoutFileRefused when the file is private, too large or its path leads out of the folder
     */
    public function readImported(Actor $actor, string $path, array $privateFiles): Option;

    /**
     * The paths of the files of that name in the named folders of the actor's folder and one level below them; none
     * for an actor without a folder on the server.
     *
     * @param  Actor  $actor
     * @param  list<string>  $folders
     * @param  string  $fileName
     * @return list<string>
     *
     * @throws CheckoutFileRefused when there are more files than a caller may read
     */
    public function list(Actor $actor, array $folders, string $fileName): array;
}
