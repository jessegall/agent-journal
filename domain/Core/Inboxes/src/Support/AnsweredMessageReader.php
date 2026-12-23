<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Inboxes\Contracts\AnsweredMessageSource;

/**
 * Finds which message an agent answers when it names none, as the enabled domains say, such as a subagent its brief.
 */
final readonly class AnsweredMessageReader
{
    public function __construct(private Journal $journal) {}

    /**
     * The id of the message the writer answers in the inbox; none when what it writes there answers nothing.
     *
     * @param  string  $inboxId
     * @param  string  $writerId
     * @return Option<string>
     */
    public function answeredBy(string $inboxId, string $writerId): Option
    {
        foreach ($this->journal->extensions()->implementing(AnsweredMessageSource::class)->make() as $source) {
            foreach ($source->answeredBy($inboxId, $writerId) as $messageId) {
                return new Some($messageId);
            }
        }

        return new None();
    }
}
