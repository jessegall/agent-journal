<?php

declare(strict_types=1);

namespace Domain\Terminals\Policies;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserActorType;
use App\Engine\Options\Some;
use Domain\Machines\Contracts\MachinesApi;
use Domain\Machines\MachineFilters;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Container\Attributes\Scoped;

/**
 * An agent on a machine can be stopped by the user who connected it.
 */
#[Scoped]
final readonly class MachineAgentPolicy
{
    public function __construct(private UserActorType $users, private MachinesApi $machines) {}

    /**
     * Whether this user owns the machine for the run.
     */
    public function update(Actor $actor, MachineAgent $machineAgent): bool
    {
        $filters = MachineFilters::forUser($actor->actorId())->only($machineAgent->machine_id);

        return $this->users->includes($actor) && $this->machines->exists($filters);
    }

    /**
     * Whether the actor can request a move, with a separate check for the user's instruction.
     */
    public function use(Actor $actor, MachineAgent $machineAgent): bool
    {
        if ($this->update($actor, $machineAgent)) {
            return true;
        }

        $chat = TerminalChat::findById($machineAgent->terminal_chat_id);

        return $chat->filter(static fn (TerminalChat $record): bool => (
            $record->agent_actor_id === $actor->actorId() || $record->parent_actor_id->isSameAs(
                new Some($actor->actorId()),
            )
        ))->isDefined();
    }
}
