<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Actors\ActorResolver;
use App\Engine\Shell\Events\ProcessFinished;
use App\Engine\Shell\ProcessReader;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Messages\ReplyTriggerResolver;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\InboxesApi;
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
        private InboxesApi $inboxes,
        private Dispatcher $jobs,
        private ReplyTriggerResolver $triggers,
    ) {}

    /**
     * Queues the agent's reply in each inbox where a message waits for it, once it has no command left running in the
     * background.
     */
    public function handle(ProcessFinished $finished): void
    {
        $isIdleAgent = Agent::query()->ofActorIds([$finished->actorId])->exists()
            && $this->processes->runningInBackgroundOf($finished->actorId) === [];

        if (! $isIdleAgent) {
            return;
        }

        $actor = $this->actors->actorOf($finished->actorId);
        $waiting = $this->inboxes->waitingMessagesOf($actor);

        foreach ($this->triggers->triggersOf($waiting) as $trigger) {
            $this->jobs->dispatch(new ReplyToMessage($actor->getKey(), $trigger->inboxId, $trigger->messageId));
        }
    }
}
