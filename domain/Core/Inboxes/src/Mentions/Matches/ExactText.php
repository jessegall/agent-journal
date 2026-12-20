<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mentions\Matches;

use App\Engine\Domains\ModelQuery;
use Domain\Core\Inboxes\Contracts\MentionMatch;
use Domain\Core\Inboxes\Mentions\Mention;
use Domain\Core\Inboxes\Mentions\MentionText;
use Override;

/**
 * Recognises a record by exactly its name, capitals, accents and punctuation aside.
 */
final readonly class ExactText implements MentionMatch
{
    /**
     * @param  literal-string  $column
     */
    public function __construct(private string $column) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function find(ModelQuery $records, MentionText $text, array $words): array
    {
        $close = new CloseText($this->column, percent: 100)->find($records, $text, $words);

        return array_values(array_filter($close, static fn (Mention $mention): bool => $mention->isExact()));
    }
}
