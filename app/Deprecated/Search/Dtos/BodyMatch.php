<?php

declare(strict_types=1);

namespace App\Deprecated\Search\Dtos;

use Spatie\LaravelData\Dto;
use App\Deprecated\Search\Dtos\SearchResult;

/**
 * Where the words matched in a record's long text: the segment that was read, the column in it where the match
 * starts, the character offset of that start in the whole text, and its line there, from 1.
 *
 * @deprecated
 */
final class BodyMatch extends Dto
{
    public function __construct(
        public readonly string $segment,
        public readonly int $column,
        public readonly int $characterOffset,
        public readonly int $line,
    ) {}

    /**
     * The excerpt a hit shows: the match with the given number of characters before it, cut to an excerpt's length.
     */
    public function excerpt(int $contextCharacters): string
    {
        $start = max(0, $this->column - $contextCharacters);

        return mb_substr(
            $this->segment,
            $start,
            SearchResult::EXCERPT_CHARACTER_LIMIT,
        );
    }
}
