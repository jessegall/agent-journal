<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Contracts;

use App\Engine\Options\Option;
use Domain\Core\Inboxes\Support;
use Illuminate\Container\Attributes\Bind;

/**
 * Finds which message an agent answers when it names none.
 */
#[Bind(Support\AnsweredMessageReader::class)]
interface AnsweredMessageReader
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
