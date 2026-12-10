<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

/**
 * How wide a card's line runs in the chat: fitted to its text, or across the whole chat, such as a compaction.
 *
 * @deprecated
 */
enum CardWidth: string
{
    case Fitted = 'fitted';
    case Full = 'full';
}
