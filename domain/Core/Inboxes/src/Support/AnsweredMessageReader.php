<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Inboxes\Contracts;
use Domain\Core\Inboxes\Contracts\AnsweredMessageSource;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * Finds which message an agent answers when it names none, as the enabled domains say, such as a child agent its brief.
 */
#[Scoped]
final readonly class AnsweredMessageReader implements Contracts\AnsweredMessageReader
{
    public function __construct(private Journal $journal) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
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
