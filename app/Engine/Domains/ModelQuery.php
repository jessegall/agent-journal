<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Options\Option;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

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
}
