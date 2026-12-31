<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Actors\CurrentActor;
use App\Engine\Bus\Attributes\DisplayOnly;
use Domain\Chat\Broadcasts\StartedAgentNarrationShown;
use Domain\Chat\Data\TalkMessageData;
use Domain\Chat\Dto\StartedAgentOwner;
use Domain\Chat\Entries\ChatEntryReader;
use Domain\Chat\Support\ChatInboxReader;
use Domain\Chat\Support\StartedAgentCache;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Events\MessageCreated;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Sends a line of narration of a child agent to whom it works for, as the talk with it shows it.
 */
#[DisplayOnly]
final readonly class ShowStartedAgentNarration
{
    public function __construct(
        private StartedAgentCache $agents,
        private ChatInboxReader $inboxes,
        private ChatEntryReader $entries,
        private CurrentActor $current,
        private Dispatcher $events,
    ) {}

    /**
     * Sends the line; nothing for any other message, or for narration of an agent nobody follows.
     */
    public function handle(MessageCreated $created): void
    {
        if (! $created->isNarration) {
            return;
        }

        foreach ($this->agents->ownerOf($created->writerId) as $agent) {
            foreach ($this->inboxes->findById($created->inboxId) as $inbox) {
                $send = fn () => $this->send($agent, $inbox, $created->messageId);

                $this->current->actingAs($agent->userId, $send);
            }
        }
    }

    /**
     * Sends the user the line as they see it; nothing for one that was deleted since.
     */
    private function send(StartedAgentOwner $agent, InboxContract $inbox, string $messageId): void
    {
        foreach ($this->entries->messageIn($inbox, $messageId) as $entry) {
            $message = TalkMessageData::ofMessage($entry, isOwn: false, isByAssignee: true);

            $this->events->dispatch(new StartedAgentNarrationShown($agent->userId, $agent->agentId, $message));
        }
    }
}
