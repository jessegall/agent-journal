<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\CurrentActor;
use Domain\Chat\Entries\Dto\ChatEntryPage;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Http\Request;

/**
 * Takes the messages a page shows as read by its viewer, but for the replies to the viewer: the browser says when one of
 * those was on the screen.
 */
#[Scoped]
final readonly class ShownMessageOpener
{
    public function __construct(
        private InboxesApi $inboxes,
        private CurrentActor $current,
        private Request $request,
    ) {}

    /**
     * Takes every unread message of a chat that is opened as read, but for the replies to the viewer and what is important:
     * those stay missed until they were on the screen.
     */
    public function openNewest(InboxContract $inbox): void
    {
        if ($this->isLoadedAhead()) {
            return;
        }

        foreach ($this->current->acting() as $viewer) {
            $filters = MessageFilters::inInbox($inbox->id)->unreadBy($viewer);

            $this->inboxes->read([$inbox->id], $this->versionsToRead($filters, $viewer));
        }
    }

    /**
     * Records the version of each unread message the page shows, but for the replies to the viewer and what is important.
     */
    public function open(InboxContract $inbox, ChatEntryPage $page): void
    {
        $versions = $page->messageVersions();

        if ($versions === [] || $this->isLoadedAhead()) {
            return;
        }

        $viewer = $this->current->actor();
        $filters = MessageFilters::inInbox($inbox->id)->only(array_keys($versions))->unreadBy($viewer);
        $shown = array_intersect_key($versions, $this->versionsToRead($filters, $viewer));

        $this->inboxes->read([$inbox->id], $shown);
    }

    /**
     * The versions of the unread messages by their id, without the replies to the viewer and what is important.
     *
     * @param  MessageFilters  $filters
     * @param  Actor  $viewer
     * @return array<string, int>
     */
    private function versionsToRead(MessageFilters $filters, Actor $viewer): array
    {
        $unread = $this->inboxes->findMessages($filters, new MessageHeaders());

        if ($unread->isEmpty()) {
            return [];
        }

        $meant = $this->inboxes->findMessages($filters->meantFor($viewer), new MessageHeaders());

        return $unread->diffKeys($meant)->pluck('version', 'id')->all();
    }

    /**
     * Whether the browser only loads the page in case the viewer opens it, such as while the pointer is on its link.
     */
    private function isLoadedAhead(): bool
    {
        return $this->request->prefetch();
    }
}
