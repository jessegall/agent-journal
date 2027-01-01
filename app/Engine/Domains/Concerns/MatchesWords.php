<?php

declare(strict_types=1);

namespace App\Engine\Domains\Concerns;

use App\Engine\Domains\FoundByAny;
use App\Engine\Search\Dto\SearchTerms;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOneOrMany;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query;

/**
 * The search scope of a model whose rows are found by the words of one column, the column its WORDS_COLUMN constant
 * names, and by the words of any attribute a search looks in.
 */
trait MatchesWords
{
    /**
     * Keeps the rows whose words column holds the words.
     *
     * @param  Builder<static>  $query
     * @param  string  $words
     */
    #[Scope]
    protected function containingWords(Builder $query, string $words): void
    {
        $literal = addcslashes($words, '%_\\');

        $query->whereLike(static::WORDS_COLUMN, "%{$literal}%");
    }

    /**
     * Keeps the rows that hold the words in one of the attributes; messages.body is the body of the parts in the relation
     * messages.
     *
     * @param  Builder<static>  $query
     * @param  list<string>  $attributes
     * @param  string  $words
     */
    #[Scope]
    protected function holdingWordsIn(Builder $query, array $attributes, string $words): void
    {
        $query->scopes(['holdingTerms' => [$attributes, SearchTerms::phrase($words)]]);
    }

    /**
     * Keeps the rows that hold in one of the attributes what the terms look for, those with the most words first when
     * the terms are ranked.
     *
     * @param  Builder<static>  $query
     * @param  list<string>  $attributes
     * @param  SearchTerms  $terms
     */
    #[Scope]
    protected function holdingTerms(Builder $query, array $attributes, SearchTerms $terms): void
    {
        self::keepHolding($query, $attributes, $terms);
    }

    /**
     * Keeps the rows that hold in one of the attributes what the terms look for, for a model whose own scope adds to it.
     *
     * @param  Builder<static>  $query
     * @param  list<string>  $attributes
     * @param  SearchTerms  $terms
     * @return void
     */
    private static function keepHolding(Builder $query, array $attributes, SearchTerms $terms): void
    {
        $finds = self::findsHolding($query->getModel(), $attributes, $terms);

        if ($terms->isRanked()) {
            FoundByAny::rank($query, $finds);

            return;
        }

        FoundByAny::keep($query, $finds);
    }

    /**
     * Puts the rows whose words column holds the words first, the newest first within each part.
     *
     * @param  Builder<static>  $query
     * @param  string  $words
     */
    #[Scope]
    protected function namedFirst(Builder $query, string $words): void
    {
        $literal = addcslashes($words, '%_\\');
        $isNamed = 'case when '.static::WORDS_COLUMN.' ilike ? then 0 else 1 end';

        $query->orderByRaw($isNamed, ["%{$literal}%"])->latest('id');
    }

    /**
     * The finds of the keys of the rows that hold what is looked for, one for the own columns and one for each relation.
     *
     * @param  Model  $model
     * @param  list<string>  $attributes
     * @param  SearchTerms  $terms
     * @return list<Query\Builder>
     */
    private static function findsHolding(Model $model, array $attributes, SearchTerms $terms): array
    {
        $columns = [];
        $finds = [];

        foreach ($attributes as $attribute) {
            $relation = strstr($attribute, '.', before_needle: true);

            if ($relation === false) {
                $columns[] = $attribute;

                continue;
            }

            $finds[] = self::findInParts($model, $relation, substr($attribute, strlen($relation) + 1), $terms);
        }

        if ($columns !== []) {
            $own = $model->newQueryWithoutScopes();

            $terms->limit($own, $model, $columns);

            $finds[] = self::keysOf($own->toBase(), $model->getQualifiedKeyName(), $columns, $terms);
        }

        return $finds;
    }

    /**
     * The find of the keys of the rows with a part in the relation that holds what is looked for in the column, read from
     * the table of the parts alone.
     *
     * @param  Model  $model
     * @param  string  $relation
     * @param  string  $column
     * @param  SearchTerms  $terms
     * @return Query\Builder
     */
    private static function findInParts(Model $model, string $relation, string $column, SearchTerms $terms): Query\Builder
    {
        /**
         * @var HasOneOrMany<Model, Model, mixed> $parts
         */
        $parts = Relation::noConstraints(static fn (): Relation => $model->{$relation}());
        $found = $parts->getQuery()->reorder();

        $terms->limit($found, $parts->getRelated(), [$column]);

        return self::keysOf($found->toBase(), $parts->getQualifiedForeignKeyName(), [$column], $terms);
    }

    /**
     * The find narrowed to the key of each row, with how many words the row holds when the terms are ranked.
     *
     * @param  Query\Builder  $find
     * @param  string  $key
     * @param  list<string>  $columns
     * @param  SearchTerms  $terms
     * @return Query\Builder
     */
    private static function keysOf(Query\Builder $find, string $key, array $columns, SearchTerms $terms): Query\Builder
    {
        if (! $terms->isRanked()) {
            return $find->select($key);
        }

        [$score, $bindings] = $terms->scoreOf($find->getGrammar(), $columns);

        return $find->select("{$key} as found_key")->selectRaw("{$score} as score", $bindings);
    }
}
