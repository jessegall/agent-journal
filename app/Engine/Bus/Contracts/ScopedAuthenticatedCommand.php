<?php

declare(strict_types=1);

namespace App\Engine\Bus\Contracts;

use App\Engine\Actors\Contracts\ActorType;

/**
 * An authenticated command that only one type of actor may run: the bus refuses it for any other, from a page, a tool,
 * a job or a script.
 */
interface ScopedAuthenticatedCommand extends AuthenticatedCommand
{
    /**
     * The type of actor that may run the command.
     *
     * @return class-string<ActorType>
     */
    public static function actorType(): string;
}
