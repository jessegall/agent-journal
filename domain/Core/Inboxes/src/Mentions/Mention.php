<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mentions;

use App\Engine\Records\RecordReference;

/**
 * A group of words that names a record, with how sure that is.
 */
final readonly class Mention
{
    /**
     * Two names this close to the same words are equally good, so neither is meant.
     */
    private const int UNCLEAR_PERCENT = 3;

    /**
     * @param  RecordReference  $record
     * @param  WordGroup  $group
     * @param  int  $percent  how close the words are to the record's own
     * @param  int  $nameLength  how many words the name has; none for a number or an id, which are never in doubt
     * @param  bool  $isNamedByType  whether the word for such a record stands beside it
     */
    private function __construct(
        public RecordReference $record,
        public WordGroup $group,
        private int $percent,
        private int $nameLength,
        private bool $isNamedByType,
    ) {}

    /**
     * The mention of a record by its number or its id.
     */
    public static function certain(RecordReference $record, WordGroup $group): self
    {
        return new self($record, $group, 100, PHP_INT_MAX, true);
    }

    /**
     * The mention of a record by its name.
     */
    public static function named(
        RecordReference $record,
        WordGroup $group,
        int $percent,
        int $nameLength,
        bool $isNamedByType,
    ): self {
        return new self($record, $group, $percent, $nameLength, $isNamedByType);
    }

    /**
     * Orders the surest first: a number or an id, then the longest name, then one with its kind beside it, then the closest.
     */
    public static function compare(self $one, self $other): int
    {
        return [$other->nameLength, $other->isNamedByType, $other->percent]
            <=> [$one->nameLength, $one->isNamedByType, $one->percent];
    }

    /**
     * Whether the words are exactly the record's own.
     */
    public function isExact(): bool
    {
        return $this->percent === 100;
    }

    /**
     * Whether the mention shares no word of the text with the other one.
     */
    public function isApartFrom(self $other): bool
    {
        return ! $this->group->overlaps($other->group);
    }

    /**
     * Whether the other mention gives the same words to another record about equally well.
     */
    public function isUnclearBeside(self $other): bool
    {
        return $this->group->overlaps($other->group)
            && $this->record->doesNotEqual($other->record)
            && $this->nameLength === $other->nameLength
            && $this->isNamedByType === $other->isNamedByType
            && abs($this->percent - $other->percent) <= self::UNCLEAR_PERCENT;
    }
}
