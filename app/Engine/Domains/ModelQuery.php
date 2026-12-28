<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Options\Option;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query;
use Illuminate\Support\LazyCollection;

/**
 * The query of a domain model: Eloquent's builder with reads that give back an Option.
 *
 * @template TModel of Model
 *
 * @extends Builder<TModel>
 */
final class ModelQuery extends Builder
{
    /**
     * How much of a text has to be found in another one, from 0 to 1, for a closer look.
     */
    private const float LEAST_SIMILARITY = 0.4;

    /**
     * Which part of the words of a record has to stand in a long text as they are.
     */
    private const float SHARED_WORDS = 0.5;

    /**
     * The first record the query finds; none when it finds none.
     *
     * @return Option<TModel>
     */
    public function option(): Option
    {
        $first = $this->first();

        return Option::fromValue($first);
    }

    /**
     * The records in their order, read in parts, so no query gives back more than the journal allows.
     *
     * @return LazyCollection<int, TModel>
     */
    public function inParts(): LazyCollection
    {
        return $this->lazy(QueryLimit::MOST_RECORDS);
    }

    /**
     * The records by their id, read in parts and held for a change, also for one that takes them out of the query.
     *
     * @return LazyCollection<int, TModel>
     */
    public function inPartsForChange(): LazyCollection
    {
        return $this->lazyById(QueryLimit::MOST_RECORDS);
    }

    /**
     * What the records hold in a column of text, such as their ids, in their order.
     *
     * @param  string  $column
     * @return list<string>
     */
    public function textsOf(string $column): array
    {
        return array_map(strval(...), $this->pluck($column)->values()->all());
    }

    /**
     * Keeps the records that hold one of the values in the column.
     *
     * @param  string  $column
     * @param  list<string|int>  $values
     * @return $this
     */
    public function havingOneOf(string $column, array $values): static
    {
        return $this->whereIn($column, $values);
    }

    /**
     * Keeps the records whose text in the column looks like some part of the given text, spelling mistakes aside: at most
     * this many, the closest first.
     *
     * @param  literal-string  $column
     * @param  string  $text
     * @param  int  $limit
     * @return $this
     */
    public function resemblingWordsOf(string $column, string $text, int $limit): static
    {
        $similarity = "word_similarity({$column}, ?)";

        return $this
            ->whereRaw("{$similarity} >= ?", [$text, self::LEAST_SIMILARITY])
            ->orderByRaw("{$similarity} desc", [$text])
            ->limit($limit);
    }

    /**
     * Does what resemblingWordsOf does for a long text in plain words, at a fraction of the work: only a record of which
     * enough words stand in the text as they are is held against it. Words of up to three letters stand in every text, so
     * they count only for a record without a longer one.
     *
     * @param  literal-string  $column
     * @param  string  $text  in small letters, a space between two words
     * @param  int  $limit
     * @return $this
     */
    public function resemblingWordsOfLongText(string $column, string $text, int $limit): static
    {
        $words = array_unique(explode(' ', $text));
        $given = json_encode(array_values($words), JSON_THROW_ON_ERROR);

        return $this
            ->whereRaw(<<<SQL
                case when (
                    select coalesce(
                        avg((word = any(array(select jsonb_array_elements_text(?::jsonb))))::int)
                            filter (where length(word) > 3),
                        avg((word = any(array(select jsonb_array_elements_text(?::jsonb))))::int)
                    )
                    from regexp_split_to_table(lower({$column}), '[^[:alnum:]]+') as word
                    where word <> ''
                ) >= ? then word_similarity({$column}, ?) >= ? else false end
                SQL, [$given, $given, self::SHARED_WORDS, $text, self::LEAST_SIMILARITY])
            ->orderByRaw("word_similarity({$column}, ?) desc", [$text])
            ->limit($limit);
    }

    /**
     * The id of each record and what it holds in the column, as texts under a label that says where they came from, so the
     * queries of several models can be read as one.
     *
     * @param  literal-string  $column
     * @param  string  $label
     * @return Query\Builder
     */
    public function labelledTextsOf(string $column, string $label): Query\Builder
    {
        return $this->toBase()->selectRaw("?::text as label, id::text as id, {$column}::text as text", [$label]);
    }
}
