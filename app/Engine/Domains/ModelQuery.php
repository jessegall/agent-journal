<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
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
     * The letters with an accent, and behind them the same letters without one, as plain words are written.
     */
    private const string ACCENTED = 'àáâãäåçèéêëìíîïñòóôõöùúûüýÿ';

    private const string UNACCENTED = 'aaaaaaceeeeiiiinooooouuuuyy';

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
     * The records by their id, read in parts, also for a change that takes them out of the query.
     *
     * @return LazyCollection<int, TModel>
     */
    public function inPartsById(): LazyCollection
    {
        return $this->lazyById(QueryLimit::MOST_RECORDS);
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

        $values = $this->clone()->limit(QueryLimit::MOST_RECORDS)->pluck($column, $keyColumn);

        if ($values->count() < QueryLimit::MOST_RECORDS) {
            return $values;
        }

        // Records that stand equal in the order would else change places between two parts.
        $ordered = $this->clone()->orderBy($key->getOrElse($column))->limit(QueryLimit::MOST_RECORDS);
        $values = new Collection();

        do {
            $part = $ordered->clone()->offset($values->count())->pluck($column, $keyColumn);
            $values = $key->isDefined() ? $values->union($part) : $values->concat($part);
        } while ($part->count() === QueryLimit::MOST_RECORDS);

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
     * Keeps the records of which the column stands in the long text as it is written, the longest first. Comparing every
     * record with such a text letter by letter, as resemblingWordsOf does, costs more the longer the text is.
     *
     * @param  literal-string  $column
     * @param  string  $text  in small letters, a space between two words
     * @param  int  $limit
     * @return $this
     */
    public function standingInText(string $column, string $text, int $limit): static
    {
        $letters = "translate(lower({$column}), ?, ?)";
        $words = "btrim(regexp_replace({$letters}, '[^a-z0-9]+', ' ', 'g'))";
        // Most names already differ in how they begin, which is cheaper to see than the name in plain words.
        $beginning = "substring(lower({$column}) from '[a-z0-9]+ ?[a-z0-9]*')";
        // A number such as 1.5 is one word in a plain text and two in the column.
        $given = strtr($text, '.,', '  ');

        return $this
            ->whereRaw("strpos(?, {$beginning}) > 0", [$given])
            ->whereRaw("strpos(?, ' ' || {$words} || ' ') > 0", [" {$given} ", self::ACCENTED, self::UNACCENTED])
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
}
