<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Contracts\ConversationChat;
use Domain\Chat\Data\MissedReplyData;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Override;

/**
 * Reads the replies to the viewer in the open chat that were not on the screen yet, the oldest first.
 *
 * @implements PageResolver<list<MissedReplyData>>
 */
final readonly class MissedRepliesResolver implements PageResolver
{
    /**
     * The most replies the list shows: the newest of them.
     */
    private const int SHOWN_LIMIT = 100;

    public function __construct(
        private ConversationChat $chat,
        private InboxesApi $inboxes,
        private CurrentActor $current,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): array
    {
        foreach ($this->current->acting() as $viewer) {
            $filters = MessageFilters::inInbox($this->chat->recordId())
                ->unreadBy($viewer)
                ->replyingTo($viewer)
                ->last(self::SHOWN_LIMIT);

            return array_values(MissedReplyData::collect($this->inboxes->findMessages($filters)->all()));
        }

        return [];
    }
}
