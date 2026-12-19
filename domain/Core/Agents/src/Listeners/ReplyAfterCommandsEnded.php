<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\Shell\Events\ProcessFinished;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Messages\ReplyTriggerResolver;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Starts the turns an agent's commands held back, once the last of them ended: a reply to the newest message that waits
 * for the agent in each inbox.
 */
final readonly class ReplyAfterCommandsEnded
{
    public function __construct(
        private ProcessReader $processes,
        private ActorResolver $actors,
        private Dispatcher $jobs,
        private ReplyTriggerResolver $triggers,
    ) {}

    /**
     * Queues the agent's reply in each inbox where a message waits for it, once it has no command left running in the
     * background.
     */
    public function handle(ProcessFinished $finished): void
    {
        if (! $this->isIdleAgent($finished)) {
            return;
        }

        $actor = $this->actors->actorOf($finished->actorId);

        foreach ($this->triggers->triggersFor($actor) as $trigger) {
            $this->jobs->dispatch(new ReplyToMessage($actor->actorId(), $trigger->inboxId, $trigger->id));
        }
    }

    /**
     * Whether it is idle agent.
     */
    private function isIdleAgent(ProcessFinished $finished): bool
    {
        return Agent::query()->forActorIds([$finished->actorId])->exists()
            && $this->processes->runningInBackgroundOf($finished->actorId) === [];
    }
}
