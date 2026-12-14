<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Actors\ActorResolver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Shell\Events\ProcessFinished;
use App\Engine\Shell\ProcessReader;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Starts the turns an agent's commands held back, once the last of them ended: a reply to the newest message that waits
 * for the agent in each inbox.
 */
final readonly class ReplyAfterCommandsEnded
{
    private const int INBOX_LIMIT = 20;

    public function __construct(
        private ProcessReader $processes,
        private ActorResolver $actors,
        private InboxesApi $inboxes,
        private Dispatcher $jobs,
    ) {}

    /**
     * Queues the agent's replies when it has no command left running in the background.
     */
    public function handle(ProcessFinished $finished): void
    {
        $isIdleAgent = Agent::query()->ofActorIds([$finished->actorId])->exists()
            && $this->processes->runningInBackgroundOf($finished->actorId) === [];

        if (! $isIdleAgent) {
            return;
        }

        $actor = $this->actors->actorOf($finished->actorId);

        foreach ($this->inboxes->newestShownWithUnreadCounts($actor, self::INBOX_LIMIT) as $inbox) {
            $this->replyIn($actor, $inbox);
        }
    }

    /**
     * Queues the agent's reply to the newest message that waits for it in the inbox; nothing when none waits.
     */
    private function replyIn(Actor $actor, Inbox $inbox): void
    {
        if ($inbox->unread_count === 0) {
            return;
        }

        $waitingIds = $this->inboxes->waitingMessageIdsOf($inbox->id, $actor);

        foreach (array_slice($waitingIds, -1) as $newestId) {
            $this->jobs->dispatch(new ReplyToMessage($actor->getKey(), $inbox->id, $newestId));
        }
    }
}
