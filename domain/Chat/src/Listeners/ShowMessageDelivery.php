<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\NewestDisplay;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Chat\Broadcasts\ChatDeliveryShown;
use Domain\Chat\Data\MessageDeliveryData;
use Domain\Chat\Enums\MessageDelivery;
use Domain\Chat\Support\ChatAgentReader;
use Domain\Chat\Support\ChatMemberCache;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\MessageRead;
use Domain\Core\Inboxes\Events\MessageReaderRemoved;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\MessageFilters;
use Illuminate\Contracts\Events\Dispatcher;
use Override;

/**
 * Sends the users in a chat how far a message has come once somebody read it, or has to read it again.
 */
#[DisplayOnly]
final readonly class ShowMessageDelivery implements NewestDisplay
{
    public function __construct(
        private InboxesApi $inboxes,
        private ChatMemberCache $members,
        private ChatAgentReader $chatAgents,
        private ActorResolver $actors,
        private Dispatcher $events,
    ) {}

    /**
     * Sends each of them the message as it stands for them; nothing when the chat does not show who read it.
     */
    public function handle(MessageRead|MessageReaderRemoved $event): void
    {
        if (! $event->isShown) {
            return;
        }

        $filters = InboxFilters::all()->withMembers()->only($event->inboxId);

        foreach ($this->inboxes->findFirst($filters) as $inbox) {
            $isAgentAway = $this->chatAgents->isAgentAway($inbox);

            foreach ($this->members->idsOf($event->inboxId) as $viewerId) {
                $this->sendTo($viewerId, $event, $isAgentAway);
            }
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function shownBy(object $event): Option
    {
        if ($event instanceof MessageRead || $event instanceof MessageReaderRemoved) {
            return new Some("{$event->messageId} {$event->readerId}");
        }

        return new None();
    }

    /**
     * Sends the user how far the message has come for them; nothing for one that was deleted.
     */
    private function sendTo(string $viewerId, MessageRead|MessageReaderRemoved $event, bool $isAgentAway): void
    {
        $viewer = $this->actors->actorOf($viewerId);
        $filters = MessageFilters::inInbox($event->inboxId)->only($event->messageId)->withDelivery($viewer);

        foreach ($this->inboxes->findMessages($filters) as $message) {
            $delivery = MessageDeliveryData::of(MessageDelivery::of($message, $isAgentAway));
            $isReadByViewer = $event instanceof MessageRead && $event->readerId === $viewerId;

            $this->events->dispatch(
                new ChatDeliveryShown($viewerId, $event->inboxId, $event->messageId, $delivery, $isReadByViewer),
            );
        }
    }
}
