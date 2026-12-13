<?php

declare(strict_types=1);

namespace App\Engine\Instructions\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Instructions\Dtos\Instruction;

/**
 * Says which pieces of instructions an actor does not get.
 */
interface InstructionFilter
{
    /**
     * Whether the actor does not get the piece.
     */
    public function rejects(Actor $actor, Instruction $instruction): bool;
}
