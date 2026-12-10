<?php

declare(strict_types=1);

namespace App\Deprecated\Search\Dtos;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Spatie\LaravelData\Dto;
use App\Deprecated\Search\Dtos\BodyMatch;
use App\Deprecated\Search\Dtos\SearchResult;
use App\Deprecated\Search\Dtos\HitIdentity;
use App\Deprecated\Search\Dtos\SearchText;

/**
 * The long text of a searchable the shared tiered search reads in segments after the title tiers: its column, how
 * a match in a segment becomes an excerpt hit, and how a held excerpt hit is checked again against the current
 * record, which answers null when the excerpt is gone.
 *
 * @template TModel of Model
 *
 * @deprecated
 */
final class SearchableBody extends Dto
{
    /**
     * @param  literal-string  $column  the column of the long text, named by its owner's code
     * @param  Closure(TModel, BodyMatch): SearchResult  $hitOf  the row and where the words matched in its text
     * @param  Closure(TModel, string, HitIdentity, SearchText): (SearchResult|null)  $excerptOf  the row, its whole
     *                                                                                            text, the held hit
     *                                                                                            and the words
     */
    public function __construct(
        public readonly string $column,
        public readonly Closure $hitOf,
        public readonly Closure $excerptOf,
    ) {}

    /**
     * @param  TModel  $record
     */
    public function hit(Model $record, BodyMatch $match): SearchResult
    {
        return ($this->hitOf)($record, $match);
    }

    /**
     * @param  TModel  $record
     */
    public function excerpt(Model $record, string $text, HitIdentity $held, SearchText $words): SearchResult|null
    {
        return ($this->excerptOf)($record, $text, $held, $words);
    }
}
