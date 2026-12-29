<?php

declare(strict_types=1);

namespace App\Engine\Domains\Concerns;

use App\Engine\Domains\FoundByAny;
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
        $literal = addcslashes($words, '%_\\');

        FoundByAny::keep($query, self::findsHolding($query->getModel(), $attributes, "%{$literal}%"));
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
     * The finds of the keys of the rows that hold the pattern, one for the own columns and one for each relation.
     *
     * @param  Model  $model
     * @param  list<string>  $attributes
     * @param  string  $pattern
     * @return list<Query\Builder>
     */
    private static function findsHolding(Model $model, array $attributes, string $pattern): array
    {
        $columns = [];
        $finds = [];

        foreach ($attributes as $attribute) {
            $relation = strstr($attribute, '.', before_needle: true);

            if ($relation === false) {
                $columns[] = $attribute;

                continue;
            }

            $finds[] = self::findInParts($model, $relation, substr($attribute, strlen($relation) + 1), $pattern);
        }

        if ($columns !== []) {
            $own = $model->newQueryWithoutScopes()->whereAny($columns, 'ilike', $pattern);

            $finds[] = $own->select($model->getQualifiedKeyName())->toBase();
        }

        return $finds;
    }

    /**
     * The find of the keys of the rows with a part in the relation that holds the pattern in the column, read from the
     * table of the parts alone.
     *
     * @param  Model  $model
     * @param  string  $relation
     * @param  string  $column
     * @param  string  $pattern
     * @return Query\Builder
     */
    private static function findInParts(Model $model, string $relation, string $column, string $pattern): Query\Builder
    {
        /**
         * @var HasOneOrMany<Model, Model, mixed> $parts
         */
        $parts = Relation::noConstraints(static fn (): Relation => $model->{$relation}());

        return $parts->getQuery()
            ->whereLike($column, $pattern)
            ->reorder()
            ->select($parts->getQualifiedForeignKeyName())
            ->toBase();
    }
}
