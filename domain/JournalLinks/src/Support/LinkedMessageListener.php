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
use Domain\Core\Inboxes\Events\MessageReactionEvent;
use Domain\Core\Inboxes\Events\MessageReactionRemoved;
use Domain\Core\Inboxes\Events\MessageRead;
use Domain\Core\Inboxes\Events\MessageUpdated;
use Domain\JournalLinks\Enums\LinkChangeType;
use Domain\JournalLinks\Jobs\RecordLinkChange;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * Has a worker keep what happened to a message for the other journal, when this journal shares any chat at all.
 */
#[Scoped]
final readonly class LinkedMessageListener implements EventJobSource
{
    public function __construct(private LinkedJournalsCache $links) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function jobFor(BusMessage $event): Option
    {
        $isOfMessage = $event instanceof MessageEvent || $event instanceof MessageReactionEvent;

        if (! $isOfMessage || ! $this->links->isAnyLinked()) {
            return new None();
        }

        return self::recordingOf($event);
    }

    /**
     * The job that keeps what the event brings; none for one the other journal has no use for.
     *
     * @param  MessageEvent|MessageReactionEvent  $event
     * @return Option<RecordLinkChange>
     */
    private static function recordingOf(MessageEvent|MessageReactionEvent $event): Option
    {
        return match (true) {
            $event instanceof MessageCreated, $event instanceof MessageUpdated => new Some(
                new RecordLinkChange($event->inboxId, $event->messageId, LinkChangeType::Written),
            ),
            $event instanceof MessageDeleted => new Some(
                new RecordLinkChange($event->inboxId, $event->messageId, LinkChangeType::Deleted),
            ),
            $event instanceof MessageReactionAdded => new Some(
                self::reactionOf($event, LinkChangeType::ReactionAdded),
            ),
            $event instanceof MessageReactionRemoved => new Some(
                self::reactionOf($event, LinkChangeType::ReactionRemoved),
            ),
            $event instanceof MessageRead => new Some(new RecordLinkChange(
                $event->inboxId,
                $event->messageId,
                LinkChangeType::Read,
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
        LinkChangeType $type,
    ): RecordLinkChange {
        return new RecordLinkChange(
            $event->inboxId,
            $event->messageId,
            $type,
            new Some($event->actorId),
            new Some($event->reaction),
        );
    }
}
