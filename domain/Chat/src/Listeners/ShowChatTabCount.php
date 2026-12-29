<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\ChoosesItsGroups;
use App\Engine\Bus\Contracts\NewestDisplay;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Chat\Broadcasts\ChatTabCountShown;
use Domain\Chat\Support\ChatMemberCache;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageCountEvent;
use Domain\Core\Inboxes\Events\MessageRead;
use Domain\Core\Inboxes\Events\MessageReaderRemoved;
use Domain\Core\Inboxes\InboxFilters;
use Illuminate\Contracts\Events\Dispatcher;
use Override;

/**
 * Sends the users in a chat how many of its messages they have not read, once one comes, goes or is read.
 */
#[DisplayOnly]
final readonly class ShowChatTabCount implements NewestDisplay
{
    public function __construct(
        private InboxesApi $inboxes,
        private ChatMemberCache $members,
        private ActorResolver $actors,
        private Dispatcher $events,
    ) {}

    /**
     * Sends each user its own count; one that somebody else read counts the same for them as before.
     */
    public function handle(MessageCountEvent $event): void
    {
        if (self::shownBy($event)->isEmpty()) {
            return;
        }

        $readerId = self::readerOf($event);

        foreach ($this->members->idsOf($event->inboxId) as $viewerId) {
            if ($readerId->isEmpty() || $readerId->isSameAs(new Some($viewerId))) {
                $this->sendTo($viewerId, $event->inboxId);
            }
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function shownBy(object $event): Option
    {
        if (! $event instanceof MessageCountEvent) {
            return new None();
        }

        if ($event instanceof ChoosesItsGroups && ! $event->isInGroup(MessageCountEvent::class)) {
            return new None();
        }

        return new Some($event->inboxId.' '.self::readerOf($event)->getOrElse('everyone'));
    }

    /**
     * Who read the message, or has to read it again; none for one that came or went.
     *
     * @param  MessageCountEvent  $event
     * @return Option<string>
     */
    private static function readerOf(MessageCountEvent $event): Option
    {
        if ($event instanceof MessageRead || $event instanceof MessageReaderRemoved) {
            return new Some($event->readerId);
        }

        return new None();
    }

    /**
     * Sends the user how many messages of the chat they have not read.
     */
    private function sendTo(string $viewerId, string $inboxId): void
    {
        $viewer = $this->actors->actorOf($viewerId);
        $filters = InboxFilters::all()->withUnreadCount($viewer)->only($inboxId);

        foreach ($this->inboxes->findFirst($filters) as $inbox) {
            $this->events->dispatch(new ChatTabCountShown($viewerId, $inboxId, $inbox->unreadCount()));
        }
    }
}
