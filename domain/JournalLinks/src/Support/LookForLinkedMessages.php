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
use Domain\Core\Inboxes\Events\MessageUpdated;
use Domain\JournalLinks\Enums\LinkChangeKind;
use Domain\JournalLinks\Jobs\RecordLinkChange;
use Override;

/**
 * Has a worker keep what changed about a message for the other journal, when this journal shares any chat at all.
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
        $isAboutMessage = $event instanceof MessageCreated
            || $event instanceof MessageUpdated
            || $event instanceof MessageDeleted;

        if (! $isAboutMessage || ! $this->links->isAnyLinked()) {
            return new None();
        }

        $kind = $event instanceof MessageDeleted ? LinkChangeKind::Deleted : LinkChangeKind::Written;

        return new Some(new RecordLinkChange($event->inboxId, $event->messageId, $kind));
    }
}
