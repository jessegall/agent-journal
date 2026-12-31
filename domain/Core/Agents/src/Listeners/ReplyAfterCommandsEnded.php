<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\Shell\Events\BackgroundProcessEnded;
use App\Engine\Shell\Resources\ProcessResource;
use Domain\Core\Agents\Jobs\DeliverMessage;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Messages\ReplyTriggerResolver;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Starts the turns an agent's background commands held back, once the last of them ended: a reply to the newest message
 * that waits for the agent in each inbox. A command in the foreground holds back no turn.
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
     * Queues the agent's reply in each inbox where a message waits for it, once no command that ends by itself runs in
     * its background.
     */
    public function handle(BackgroundProcessEnded $ended): void
    {
        if (! $this->isIdleAgent($ended)) {
            return;
        }

        $actor = $this->actors->actorOf($ended->actorId);

        foreach ($this->triggers->triggersFor($actor) as $trigger) {
            $reply = new ReplyToMessage($actor->actorId(), $trigger->inboxId, $trigger->id);

            $this->jobs->dispatch(new DeliverMessage($reply));
        }
    }

    /**
     * Whether the command was an agent's that has none left in the background; work of the journal holds back no turn.
     */
    private function isIdleAgent(BackgroundProcessEnded $ended): bool
    {
        return ! $ended->isJournalWork
            && Agent::query()->forActorIds([$ended->actorId])->exists()
            && array_all(
                $this->processes->runningInBackgroundOf($ended->actorId),
                static fn (ProcessResource $process): bool => $process->type->staysOn(),
            );
    }
}
