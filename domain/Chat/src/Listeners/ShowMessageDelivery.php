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
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\Events\MessageRead;
use Domain\Core\Inboxes\Events\MessageReaderRemoved;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\MessageFilters;
use Illuminate\Contracts\Events\Dispatcher;
use Override;

/**
 * Sends the users in a chat how far a message has come once somebody read it, has to read it again, or an agent answered
 * it.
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
    public function handle(MessageRead|MessageReaderRemoved|MessageCreated $event): void
    {
        foreach (self::changedMessageIdOf($event) as $messageId) {
            $this->showIn($event->inboxId, $messageId, self::readerOf($event));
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

        if ($event instanceof MessageCreated) {
            return self::changedMessageIdOf($event);
        }

        return new None();
    }

    /**
     * The message that has come further, or less far; none when the pages of its chat do not show it, or read it
     * themselves.
     *
     * @param  MessageRead|MessageReaderRemoved|MessageCreated  $event
     * @return Option<string>
     */
    private static function changedMessageIdOf(MessageRead|MessageReaderRemoved|MessageCreated $event): Option
    {
        if ($event instanceof MessageCreated) {
            return $event->repliesToMessageId->filterNot(static fn (): bool => $event->isByViewer);
        }

        return Option::when($event->isShown, $event->messageId);
    }

    /**
     * Who read the message; none for another event.
     *
     * @param  MessageRead|MessageReaderRemoved|MessageCreated  $event
     * @return Option<string>
     */
    private static function readerOf(MessageRead|MessageReaderRemoved|MessageCreated $event): Option
    {
        if ($event instanceof MessageRead) {
            return new Some($event->readerId);
        }

        return new None();
    }

    /**
     * Sends each user of the chat how far the message has come for them.
     *
     * @param  string  $inboxId
     * @param  string  $messageId
     * @param  Option<string>  $readerId
     */
    private function showIn(string $inboxId, string $messageId, Option $readerId = new None()): void
    {
        $filters = InboxFilters::all()->withMembers()->only($inboxId);

        foreach ($this->inboxes->findFirst($filters) as $inbox) {
            $isAgentAway = $this->chatAgents->isAgentAway($inbox);

            foreach ($this->members->idsOf($inboxId) as $viewerId) {
                $isReadByViewer = $readerId->isSameAs(new Some($viewerId));
                $viewer = $this->actors->actorOf($viewerId);
                $filters = MessageFilters::inInbox($inboxId)->only($messageId)->withDelivery($viewer);

                foreach ($this->inboxes->findMessages($filters) as $message) {
                    $delivery = MessageDeliveryData::of(MessageDelivery::of($message, $isAgentAway));

                    $this->events->dispatch(
                        new ChatDeliveryShown($viewerId, $inboxId, $messageId, $delivery, $isReadByViewer),
                    );
                }
            }
        }
    }
}
