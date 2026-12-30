<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Domains\PageMemory;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;

/**
 * Reads who is in the inboxes a chat shows a box of, once for all parts of a page.
 */
final readonly class KnownMembers
{
    public function __construct(private InboxesApi $inboxes, private PageMemory $page) {}

    /**
     * The actors in each of the inboxes, by the id of the inbox; one that is gone is left out.
     *
     * @param  list<string>  $inboxIds
     * @return array<string, list<string>>
     */
    public function ofInboxes(array $inboxIds): array
    {
        return $this->page->rememberEach(self::class, $inboxIds, $this->membersOfUnread(...));
    }

    /**
     * The members of each chat that is not read yet.
     *
     * @param  list<string>  $unreadIds
     * @return array<string, list<string>>
     */
    private function membersOfUnread(array $unreadIds): array
    {
        return $this->inboxes
            ->findMany(InboxFilters::all()->withMembers()->only($unreadIds))
            ->map(static fn (InboxContract $inbox): array => $inbox->memberActorIds())
            ->all();
    }
}
