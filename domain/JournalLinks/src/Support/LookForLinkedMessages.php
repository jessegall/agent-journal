<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\EventJobSource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\Events\MessageDeleted;
use Domain\Core\Inboxes\Events\MessageEvent;
use Domain\Core\Inboxes\Events\MessageReactionAdded;
use Domain\Core\Inboxes\Events\MessageReactionRemoved;
use Domain\Core\Inboxes\Events\MessageRead;
use Domain\Core\Inboxes\Events\MessageUpdated;
use Domain\JournalLinks\Enums\LinkChangeKind;
use Domain\JournalLinks\Jobs\RecordLinkChange;
use Override;

/**
 * Has a worker keep what happened to a message for the other journal, when this journal shares any chat at all.
 */
final readonly class LookForLinkedMessages implements EventJobSource
{
    public function __construct(private LinkedJournalsCache $links) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function jobFor(BusMessage $event): Option
    {
        if (! $event instanceof MessageEvent || ! $this->links->isAnyLinked()) {
            return new None();
        }

        return self::recordingOf($event);
    }

    /**
     * The job that keeps what the event tells; none for one the other journal has no use for.
     *
     * @param  MessageEvent  $event
     * @return Option<RecordLinkChange>
     */
    private static function recordingOf(MessageEvent $event): Option
    {
        return match (true) {
            $event instanceof MessageCreated, $event instanceof MessageUpdated => new Some(
                new RecordLinkChange($event->inboxId, $event->messageId, LinkChangeKind::Written),
            ),
            $event instanceof MessageDeleted => new Some(
                new RecordLinkChange($event->inboxId, $event->messageId, LinkChangeKind::Deleted),
            ),
            $event instanceof MessageReactionAdded => new Some(
                self::reactionOf($event, LinkChangeKind::ReactionAdded),
            ),
            $event instanceof MessageReactionRemoved => new Some(
                self::reactionOf($event, LinkChangeKind::ReactionRemoved),
            ),
            $event instanceof MessageRead => new Some(new RecordLinkChange(
                $event->inboxId,
                $event->messageId,
                LinkChangeKind::Read,
                new Some($event->readerId),
            )),
            default => new None(),
        };
    }

    /**
     * The job that keeps a reaction that was given or taken back.
     */
    private static function reactionOf(
        MessageReactionAdded|MessageReactionRemoved $event,
        LinkChangeKind $kind,
    ): RecordLinkChange {
        return new RecordLinkChange(
            $event->inboxId,
            $event->messageId,
            $kind,
            new Some($event->actorId),
            new Some($event->reaction),
        );
    }
}
