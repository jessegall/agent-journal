<?php

declare(strict_types=1);

namespace Domain\Chat\Http;

use Domain\Chat\Http\Enums\ChatPageData;

/**
 * The events the chat's live props are read again on.
 */
final readonly class ChatLiveEventList
{
    /**
     * A change to the entries of the shown chat, and nothing else of it.
     */
    public const array CHAT_MESSAGES = [ChatPageData::Messages];
}
