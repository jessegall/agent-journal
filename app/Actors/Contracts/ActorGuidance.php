<?php

declare(strict_types=1);

namespace App\Actors\Contracts;

use App\Actors\ActorReference;
use App\Agents\Dtos\AgentText;

/**
 * Hands an actor guidance it reads at its next hook, and asks it for a turn to read it.
 */
interface ActorGuidance
{
    /**
     * @param  string  $key  what the guidance is for, so one turn request stands for it
     */
    public function retain(ActorReference $actor, AgentText $guidance, string $key): void;
}
