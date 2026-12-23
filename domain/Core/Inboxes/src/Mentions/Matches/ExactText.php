<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mentions\Matches;

use App\Engine\Domains\ModelQuery;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Contracts\MentionMatch;
use Domain\Core\Inboxes\Mentions\Mention;
use Domain\Core\Inboxes\Mentions\MentionCandidate;
use Domain\Core\Inboxes\Mentions\MentionText;
use Override;

/**
 * Recognises a record by exactly its name, capitals, accents and punctuation aside.
 */
final readonly class ExactText implements MentionMatch
{
    /**
     * The same names, close or not.
     */
    private CloseText $close;

    /**
     * @param  literal-string  $column
     */
    public function __construct(string $column)
    {
        $this->close = new CloseText($column, percent: 100);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function column(): string
    {
        return $this->close->column();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function candidatesIn(ModelQuery $records, MentionText $text, array $words): Option
    {
        return $this->close->candidatesIn($records, $text, $words);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function mentionsOf(MentionCandidate $candidate, MentionText $text, array $words): array
    {
        $close = $this->close->mentionsOf($candidate, $text, $words);

        return array_values(array_filter($close, static fn (Mention $mention): bool => $mention->isExact()));
    }
}
