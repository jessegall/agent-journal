<?php

declare(strict_types=1);

namespace App\Engine\Instructions\Contracts;

use App\Engine\Actors\Contracts\Actor;

/**
 * Says which pieces of instructions an actor does not get.
 */
interface InstructionFilter
{
    /**
     * The keys of the pieces the actor does not get.
     *
     * @param  Actor  $actor
     * @return list<string>
     */
    public function refusedKeys(Actor $actor): array;
}
