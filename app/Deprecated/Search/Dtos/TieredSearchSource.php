<?php

declare(strict_types=1);

namespace App\Deprecated\Search\Dtos;

use App\Deprecated\Models\Support\JournalBuilder;
use App\Deprecated\Search\Enums\ScoreTier;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Spatie\LaravelData\Dto;
use App\Deprecated\Search\Dtos\SearchableBody;
use App\Deprecated\Search\Dtos\SearchResult;
use App\Deprecated\Search\Dtos\SearchQuery;

/**
 * What a domain notifies the shared tiered search about one searchable: the rows the reader may search, the id and
 * title columns, the columns a hit needs, how a row's title is read and becomes a hit, whether the reader may open
 * a record, its complete-reference hit when the words are one, and its long text, when it offers passages.
 *
 * @template TModel of Model
 *
 * @deprecated
 */
final class TieredSearchSource extends Dto
{
    /**
     * @param  Closure(): JournalBuilder<TModel>  $admitted
     * @param  list<string>  $columns
     * @param  Closure(TModel): string  $titleOf
     * @param  Closure(TModel, ScoreTier): SearchResult  $hitOf
     * @param  Closure(string): bool  $admitsOpen
     * @param  Closure(SearchQuery, self<TModel>): (SearchResult|null)  $referenceOf
     * @param  SearchableBody<TModel>|null  $body
     */
    public function __construct(
        public readonly Closure $admitted,
        public readonly string $idColumn,
        public readonly string $titleColumn,
        public readonly array $columns,
        public readonly Closure $titleOf,
        public readonly Closure $hitOf,
        public readonly Closure $admitsOpen,
        public readonly Closure $referenceOf,
        public readonly SearchableBody|null $body = null,
    ) {}

    /**
     * @return JournalBuilder<TModel>
     */
    public function records(): JournalBuilder
    {
        return ($this->admitted)();
    }

    /**
     * @param  TModel  $record
     */
    public function titleOf(Model $record): string
    {
        return ($this->titleOf)($record);
    }

    /**
     * @param  TModel  $record
     */
    public function hit(Model $record, ScoreTier $tier): SearchResult
    {
        return ($this->hitOf)($record, $tier);
    }

    public function admitsOpen(string $recordId): bool
    {
        return ($this->admitsOpen)($recordId);
    }

    public function referenceHit(SearchQuery $query): SearchResult|null
    {
        return ($this->referenceOf)($query, $this);
    }
}
