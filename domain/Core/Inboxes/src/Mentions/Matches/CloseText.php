<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mentions\Matches;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Records\RecordReference;
use Domain\Core\Inboxes\Contracts\MentionMatch;
use Domain\Core\Inboxes\Mentions\Mention;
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
    public function find(ModelQuery $records, MentionText $text, array $words): array
    {
        $mentions = [];

        foreach ($records->resemblingWordsOf($this->column, $text->plain(), self::NAME_LIMIT)->get() as $record) {
            $name = new PlainName((string) $record->getAttribute($this->column));

            foreach ($name->groupLengths() as $length) {
                foreach ($text->groupsOf($length) as $group) {
                    array_push($mentions, ...$this->mentionIn($group, $name, $record, $words));
                }
            }
        }

        return $mentions;
    }

    /**
     * The mention of the record in the group; nothing when the words are not close enough to its name.
     *
     * @param  WordGroup  $group
     * @param  PlainName  $name
     * @param  RootModel  $record
     * @param  list<string>  $words
     * @return list<Mention>
     */
    private function mentionIn(WordGroup $group, PlainName $name, RootModel $record, array $words): array
    {
        $isNamedByType = $group->isBeside($words);
        $isPointedOut = $isNamedByType || $group->isQuoted();

        $percent = $name->closenessOf($group->text());

        if (! $this->isCloseEnough($group, $name, $isPointedOut)) {
            return [];
        }

        return [Mention::named(RecordReference::of($record), $group, $percent, $name->length(), $isNamedByType)];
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
