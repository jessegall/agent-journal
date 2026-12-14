<?php

declare(strict_types=1);

namespace App\Engine\Instructions\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Instructions\Dtos\Instruction;

/**
 * Gives the instructions of one part for an actor, such as those a domain ships.
 */
interface InstructionSource
{
    /**
     * The pieces of instructions the actor gets from this source.
     *
     * @param  Actor  $actor
     * @return list<Instruction>
     */
    public function instructionsFor(Actor $actor): array;
}
