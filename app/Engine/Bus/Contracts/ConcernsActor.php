<?php

declare(strict_types=1);

namespace App\Engine\Bus\Contracts;

/**
 * A command that says which actor it is about.
 */
interface ConcernsActor
{
    /**
     * The id of the actor the command is about.
     */
    public function concernedActorId(): string;
}
