<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Actors\CurrentActor;
use Domain\Chat\Entries\Dto\ChatEntryPage;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;

/**
 * Takes the messages a page shows as read by its viewer, but for the replies to the viewer: the browser says when one of
 * those was on the screen.
 */
final readonly class ShownMessageOpener
{
    public function __construct(private InboxesApi $inboxes, private CurrentActor $current) {}

    /**
     * Records the version of each unread message the page shows.
     */
    public function open(InboxContract $inbox, ChatEntryPage $page): void
    {
        $versions = $page->messageVersions();

        if ($versions === []) {
            return;
        }

        $viewer = $this->current->actor();
        $filters = MessageFilters::inInbox($inbox->id)->only(array_keys($versions))->unreadBy($viewer);
        $unread = $this->inboxes->findMessages($filters, new MessageHeaders());

        if ($unread->isEmpty()) {
            return;
        }

        $opened = $unread->diffKeys($this->inboxes->findMessages($filters->replyingTo($viewer), new MessageHeaders()));

        $this->inboxes->read([$inbox->id], array_intersect_key($versions, $opened->all()));
    }
}
