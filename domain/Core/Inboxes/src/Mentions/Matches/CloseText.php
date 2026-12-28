<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mentions\Matches;

use App\Engine\Domains\ModelQuery;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Core\Inboxes\Contracts\MentionMatch;
use Domain\Core\Inboxes\Mentions\Mention;
use Domain\Core\Inboxes\Mentions\MentionCandidate;
use Domain\Core\Inboxes\Mentions\MentionText;
use Domain\Core\Inboxes\Mentions\PlainName;
use Domain\Core\Inboxes\Mentions\WordGroup;
use Override;

/**
 * Recognises a record by its name, also when a letter or a word of it is wrong, missing or extra.
 */
final readonly class CloseText implements MentionMatch
{
    /**
     * The most names the database gives to look at.
     */
    private const int NAME_LIMIT = 50;

    /**
     * From how many characters on a text is long.
     */
    private const int LONG_TEXT_LENGTH = 150;

    /**
     * How close a name has to be when nothing beside it says what it names.
     */
    private const int PERCENT_ALONE = 92;

    /**
     * @param  literal-string  $column
     * @param  int  $percent
     */
    public function __construct(private string $column, private int $percent) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function column(): string
    {
        return $this->column;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function candidatesIn(ModelQuery $records, MentionText $text, array $words): Option
    {
        if (! $text->canHoldName($words)) {
            return None::create();
        }

        $plain = $text->plain();

        // Holding a name against a text costs more the longer the text is.
        if (strlen($plain) > self::LONG_TEXT_LENGTH) {
            return new Some($records->resemblingWordsOfLongText($this->column, $plain, self::NAME_LIMIT));
        }

        return new Some($records->resemblingWordsOf($this->column, $plain, self::NAME_LIMIT));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function mentionsOf(MentionCandidate $candidate, MentionText $text, array $words): array
    {
        $mentions = [];
        $name = new PlainName($candidate->value);

        foreach ($name->groupLengths() as $length) {
            foreach ($text->groupsOf($length) as $group) {
                array_push($mentions, ...$this->mentionIn($group, $name, $candidate->record, $words));
            }
        }

        return $mentions;
    }

    /**
     * The mention of the record in the group; nothing when the words are not close enough to its name.
     *
     * @param  WordGroup  $group
     * @param  PlainName  $name
     * @param  RecordReference  $record
     * @param  list<string>  $words
     * @return list<Mention>
     */
    private function mentionIn(WordGroup $group, PlainName $name, RecordReference $record, array $words): array
    {
        $isNamedByType = $group->isBeside($words);
        $isPointedOut = $isNamedByType || $group->isQuoted();

        // Most words differ so much in length that they need no comparison.
        if (! $name->canBeCloseTo($group->text(), $this->percent)) {
            return [];
        }

        $percent = $name->closenessOf($group->text());

        if (! $this->isCloseEnough($group, $name, $isPointedOut)) {
            return [];
        }

        return [Mention::named($record, $group, $percent, $name->length(), $isNamedByType)];
    }

    /**
     * Whether the words are close enough to the name; with nothing beside them that says what they name, they have to be
     * closer, to a name that can stand alone.
     */
    private function isCloseEnough(WordGroup $group, PlainName $name, bool $isPointedOut): bool
    {
        if ($isPointedOut) {
            return $name->isCloseTo($group->text(), $this->percent);
        }

        return $name->standsAlone() && $name->closenessOf($group->text()) >= self::PERCENT_ALONE;
    }
}
