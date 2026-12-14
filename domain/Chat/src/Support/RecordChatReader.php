<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Records\LinkReader;
use App\Engine\Records\RecordReference;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;
use PhpOption\Option;

/**
 * The chats about a record, found by their link to it.
 */
final readonly class RecordChatReader
{
    public function __construct(private LinkReader $links, private InboxesApi $inboxes) {}

    /**
     * The newest chat about the record the actor is in, if there is one.
     *
     * @param  RecordReference  $record
     * @param  Actor  $actor
     * @return Option<Inbox>
     */
    public function newestOf(RecordReference $record, Actor $actor): Option
    {
        $inboxIds = [];

        foreach ($this->links->of($record) as $link) {
            $inboxIds[] = $link->source()->is($record) ? $link->target_id : $link->source_id;
        }

        return $this->inboxes->newestOf($inboxIds, $actor);
    }
}
