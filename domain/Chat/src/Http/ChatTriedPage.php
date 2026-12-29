<?php

declare(strict_types=1);

namespace Domain\Chat\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Http\Screens\Contracts\TriedPageSource;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Illuminate\Contracts\Routing\UrlGenerator;
use Override;

/**
 * Has a try of an extension open one chat.
 */
final readonly class ChatTriedPage implements TriedPageSource
{
    public function __construct(
        private InboxesApi $inboxes,
        private UrlGenerator $urls,
    ) {}

    #[Override]
    public function addressesFor(Actor $actor): array
    {
        $addresses = [];

        foreach ($this->inboxes->findFirst(InboxFilters::chatsVisibleTo($actor)) as $chat) {
            $addresses[] = $this->urls->route('chats.show', ['inbox' => $chat->id], false);
        }

        return $addresses;
    }
}
