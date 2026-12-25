<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\States\Commands\PushRootStates\PushRootStatesCommand;
use App\Engine\States\Contracts\KnownFrameReader;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\States\AgentsRootState;
use Domain\Core\Inboxes\Events\MessageCreated;

/**
 * Gives an agent whose states were cleared its roots again when a message comes for it, before its states get the
 * message.
 */
final readonly class RestoreStatesOfReader
{
    public function __construct(private KnownFrameReader $frames, private CommandBus $commands) {}

    /**
     * Restores the roots of each agent in the inbox that holds none.
     */
    public function handle(MessageCreated $created): void
    {
        $holderIds = $this->frames->holdersOf(AgentsRootState::class, $created->memberActorIds);
        $clearedIds = array_values(array_diff($created->memberActorIds, $holderIds));

        foreach (Agent::query()->forActorIds($clearedIds)->textsOf('actor_id') as $agentActorId) {
            $this->commands->dispatch(new PushRootStatesCommand($agentActorId));
        }
    }
}
