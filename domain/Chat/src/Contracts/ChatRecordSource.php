<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

/**
 * The records of the model its ForRecord names that a chat used, which its tab lists beside every one that was ever docked in the chat.
 */
interface ChatRecordSource
{
    /**
     * How many records a tab of a chat lists at most: those that came into it last.
     */
    public const int LIMIT = 200;

    /**
     * The ids of the records the chat of the inbox used last, no more than the limit.
     *
     * @param  string  $inboxId
     * @return list<string>
     */
    public function recordIdsIn(string $inboxId): array;

    /**
     * The broadcasts after which the chat may have used another record, beside a record that is docked in the chat.
     *
     * @param  string  $inboxId
     * @return list<string>
     */
    public function arrivalEventsIn(string $inboxId): array;
}
