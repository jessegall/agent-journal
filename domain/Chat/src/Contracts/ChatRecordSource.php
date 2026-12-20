<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use App\Engine\Domains\RootModel;

/**
 * The records of one type a chat used, which its tab lists beside every one that was ever docked in the chat.
 */
interface ChatRecordSource
{
    /**
     * The class of the records.
     *
     * @return class-string<RootModel>
     */
    public static function recordClass(): string;

    /**
     * The ids of the records the chat of the inbox used.
     *
     * @param  string  $inboxId
     * @return list<string>
     */
    public function recordIdsIn(string $inboxId): array;
}
