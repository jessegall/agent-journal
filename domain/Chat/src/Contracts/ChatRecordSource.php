<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use Closure;

/**
 * The records of the model its ForRecord names that a chat lists.
 */
interface ChatRecordSource
{
    /**
     * How many records a tab of a chat lists, those that came into it last; only what is unfinished may go over it.
     */
    public const int LIMIT = 200;

    /**
     * The ids the chat lists, including whichever docked records belong in the list.
     *
     * @param  string  $inboxId
     * @param  Closure(): list<string>  $dockedIds
     * @return list<string>
     */
    public function recordIdsIn(string $inboxId, Closure $dockedIds): array;

    /**
     * The broadcasts after which the chat may have used another record, beside a record that is docked in the chat.
     *
     * @param  string  $inboxId
     * @return list<string>
     */
    public function arrivalEventsIn(string $inboxId): array;
}
