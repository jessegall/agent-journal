<?php

declare(strict_types=1);

namespace App\Engine\Shell\Policies;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Some;
use App\Engine\Records\RecordOwnerAccess;
use App\Engine\Shell\Models\Process;

/**
 * A process is for the agent that started it, and for the user that agent works for.
 */
final readonly class ProcessPolicy
{
    public function __construct(private ActorUserReader $users, private RecordOwnerAccess $line) {}

    /**
     * Whether the actor may read what the process prints.
     */
    public function view(Actor $actor, Process $process): bool
    {
        return $this->users->manages($actor, $process->actor_id);
    }

    /**
     * Whether the actor may change or stop the process; an agent only its own and those of the agents below it.
     */
    public function update(Actor $actor, Process $process): bool
    {
        return $this->view($actor, $process) && $this->line->decidesAbout($actor, new Some($process->actor_id));
    }
}
