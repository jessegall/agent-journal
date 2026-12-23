<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Events\DriverRunCutOff;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\ShownTextKeeper;
use Domain\Core\Agents\Turns\InboxTurnRunner;

/**
 * Keeps what an agent wrote until its turn was cut off, and says in the chat that it waits once it was cut off too often
 * to go on by itself.
 */
final readonly class FollowCutOffTurn
{
    public function __construct(
        private ShownTextKeeper $texts,
        private InboxTurnRunner $runner,
        private CurrentActor $current,
    ) {}

    /**
     * Writes the text that stands in no message yet, and after it that the agent waits when it does not go on.
     */
    public function handle(DriverRunCutOff $cutOff): void
    {
        $this->texts->keep(new RunOrigin($cutOff->runId, $cutOff->actorId, $cutOff->subject));

        if (! $cutOff->isToGoOn && Agent::query()->forActorId($cutOff->actorId)->exists()) {
            $this->writeThatItWaits($cutOff);
        }
    }

    /**
     * Writes as the agent, in the inbox of the turn, that it waits for a message.
     */
    private function writeThatItWaits(DriverRunCutOff $cutOff): void
    {
        $refusal = AgentRefused::cutOffTooOften();

        foreach (InboxSubject::inboxIdOf($cutOff->subject) as $inboxId) {
            $this->current->actingAs(
                $cutOff->actorId,
                fn () => $this->runner->refuse($cutOff->actorId, $inboxId, $refusal),
            );
        }
    }
}
