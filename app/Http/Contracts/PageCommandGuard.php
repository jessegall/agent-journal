<?php

declare(strict_types=1);

namespace App\Http\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;

/**
 * Decides for the records of its domain whether a user may run a command on them from a page.
 */
interface PageCommandGuard
{
    /**
     * Whether the guard decides about the commands of the class.
     *
     * @param  class-string<Command>  $command
     */
    public function guards(string $command): bool;

    /**
     * Whether the user may run the command; true for a command about other records.
     */
    public function allows(Command $command, Actor $user): bool;
}
