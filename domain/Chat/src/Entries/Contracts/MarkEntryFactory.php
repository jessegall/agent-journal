<?php

declare(strict_types=1);

namespace Domain\Chat\Entries\Contracts;

use App\Engine\Options\Option;
use Domain\Chat\Data\ChatEntryData;
use Domain\Chat\Models\ChatMark;

/**
 * Makes the entries of one type from the marks of a chat.
 */
interface MarkEntryFactory
{
    /**
     * The entry of the mark; none for a mark that makes no entry of this type.
     *
     * @param  ChatMark  $mark
     * @return Option<ChatEntryData>
     */
    public function entryOf(ChatMark $mark): Option;
}
