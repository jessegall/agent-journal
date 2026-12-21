<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Contracts;

use App\Engine\Options\Option;

/**
 * Knows which message an agent answers when it writes one with its tool and names none.
 */
interface AnsweredMessageSource
{
    /**
     * The id of the message the writer answers in the inbox; none when what it writes there answers nothing.
     *
     * @param  string  $inboxId
     * @param  string  $writerId
     * @return Option<string>
     */
    public function answeredBy(string $inboxId, string $writerId): Option;
}
