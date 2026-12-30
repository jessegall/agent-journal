<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Generator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query;
use Illuminate\Support\Collection;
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
        return $this->lazy(QueryLimit::RECORD_LIMIT);
    }

    /**
     * The records by their id, read in parts, also for a change that takes them out of the query.
     *
     * @return LazyCollection<int, TModel>
     */
    public function inPartsById(): LazyCollection
    {
        return LazyCollection::make(function (): Generator {
            // Asked without an order, so an index on the condition finds them, not a walk through every id there is.
            $records = $this->clone()->limit(QueryLimit::RECORD_LIMIT)->get();

            if ($records->count() === QueryLimit::RECORD_LIMIT) {
                yield from $this->lazyById(QueryLimit::RECORD_LIMIT);

                return;
            }

            yield from $records->sortBy($this->getModel()->getKeyName())->values();
        });
    }

    /**
     * What the records hold in a column of text, such as their ids, in their order and however many there are; one that
     * holds nothing is left out.
     *
     * @param  string  $column
     * @return list<string>
     */
    public function textsOf(string $column): array
    {
        $values = $this->valuesOf($column)->map(Option::plainValueOf(...))->whereNotNull();

        return $values->map(strval(...))->values()->all();
    }

    /**
     * What the records hold in the column by their own key, in their order and however many there are.
     *
     * @param  string  $column
     * @return Collection<array-key, mixed>
     */
    public function valuesByKey(string $column): Collection
    {
        return $this->valuesOf($column, new Some($this->getModel()->getKeyName()));
    }

    /**
     * What the records hold in the column, by the key column when one is given; asked in parts once there are more than
     * one query may give back.
     *
     * @param  string  $column
     * @param  Option<string>  $key
     * @return Collection<array-key, mixed>
     */
    private function valuesOf(string $column, Option $key = new None()): Collection
    {
        $keyColumn = $key->getOrElse(null);

        if ($this->getQuery()->limit !== null) {
            return $this->pluck($column, $keyColumn);
        }

        $values = $this->clone()->limit(QueryLimit::RECORD_LIMIT)->pluck($column, $keyColumn);

        if ($values->count() < QueryLimit::RECORD_LIMIT) {
            return $values;
        }

        // Records that stand equal in the order would else change places between two parts.
        $ordered = $this->clone()->orderBy($key->getOrElse($column))->limit(QueryLimit::RECORD_LIMIT);
        $values = new Collection();

        do {
            $part = $ordered->clone()->offset($values->count())->pluck($column, $keyColumn);
            $values = $this->joined($values, $part, $key);
        } while ($part->count() === QueryLimit::RECORD_LIMIT);

        return $values;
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
     * Keeps the records of which the column stands in the long text as it is written, the longest first. Only those whose
     * first word is one of the text are compared with it, which an index on that word finds.
     *
     * @param  literal-string  $column
     * @param  string  $text  in small letters, a space between two words
     * @param  int  $limit
     * @return $this
     */
    public function standingInText(string $column, string $text, int $limit): static
    {
        // A number such as 1.5 is one word in a plain text and two in the column.
        $given = strtr($text, '.,', '  ');
        $words = array_filter(explode(' ', $given), filled(...));
        $firstWords = implode(' ', array_unique($words));

        return $this
            ->whereRaw("first_word({$column}) = any(string_to_array(?, ' '))", [$firstWords])
            ->whereRaw("strpos(?, ' ' || plain_words({$column}) || ' ') > 0", [" {$given} "])
            ->orderByRaw("length({$column}) desc")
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

    /**
     * The values with the next part added.
     *
     * @param  Collection<array-key, mixed>  $values
     * @param  Collection<array-key, mixed>  $part
     * @param  Option<string>  $key
     * @return Collection<array-key, mixed>
     */
    private function joined(Collection $values, Collection $part, Option $key = new None()): Collection
    {
        if ($key->isDefined()) {
            return $values->union($part);
        }

        return $values->concat($part);
    }
}
