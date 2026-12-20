<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

/**
 * The records of the model its ForRecord names that a chat used, which its tab lists beside every one that was ever docked in the chat.
 */
interface ChatRecordSource
{
    /**
     * The ids of the records the chat of the inbox used.
     *
     * @param  string  $inboxId
     * @return list<string>
     */
    public function recordIdsIn(string $inboxId): array;
}
