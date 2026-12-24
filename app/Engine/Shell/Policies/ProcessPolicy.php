<?php

declare(strict_types=1);

namespace App\Engine\Shell\Policies;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Shell\Models\Process;

/**
 * A process is for the agent that started it, and for the user that agent works for.
 */
final readonly class ProcessPolicy
{
    public function __construct(private ActorUserReader $users) {}

    /**
     * Whether the actor may read what the process prints.
     */
    public function view(Actor $actor, Process $process): bool
    {
        return $this->users->manages($actor, $process->actor_id);
    }

    /**
     * Whether the actor may change or stop the process.
     */
    public function update(Actor $actor, Process $process): bool
    {
        return $this->view($actor, $process);
    }
}
