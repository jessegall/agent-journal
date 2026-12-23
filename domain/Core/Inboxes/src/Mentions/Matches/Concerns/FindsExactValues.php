<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mentions\Matches\Concerns;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Inboxes\Mentions\Mention;
use Domain\Core\Inboxes\Mentions\MentionCandidate;
use Domain\Core\Inboxes\Mentions\MentionText;
use Domain\Core\Inboxes\Mentions\WordGroup;
use Override;

/**
 * Finds the records whose column holds exactly what the text says.
 */
trait FindsExactValues
{
    /**
     * @param  literal-string  $column
     */
    public function __construct(private readonly string $column) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function column(): string
    {
        return $this->column;
    }

    /**
     * The records whose column holds one of the values the text says.
     *
     * @param  ModelQuery<RootModel>  $records
     * @param  MentionText  $text
     * @param  list<string>  $words
     * @return Option<ModelQuery<RootModel>>
     */
    #[Override]
    public function candidatesIn(ModelQuery $records, MentionText $text, array $words): Option
    {
        $values = array_keys(self::groupsByValue($text, $words));

        if ($values === []) {
            return None::create();
        }

        return new Some($records->havingOneOf($this->column, $values));
    }

    /**
     * The mention of the record wherever the text says its value.
     *
     * @param  MentionCandidate  $candidate
     * @param  MentionText  $text
     * @param  list<string>  $words
     * @return list<Mention>
     */
    #[Override]
    public function mentionsOf(MentionCandidate $candidate, MentionText $text, array $words): array
    {
        $groups = self::groupsByValue($text, $words)[$candidate->value];

        return array_map(Mention::certain($candidate->record, ?), $groups);
    }

    /**
     * The words of the text that say a value the column may hold, by that value.
     *
     * @param  MentionText  $text
     * @param  list<string>  $words  what users call such a record, such as document and doc
     * @return array<array-key, list<WordGroup>>
     */
    abstract private static function groupsByValue(MentionText $text, array $words): array;
}
