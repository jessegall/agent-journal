<?php

declare(strict_types=1);

namespace App\Engine\Domains\Concerns;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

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

        $query->where(static function (Builder $holding) use ($attributes, $literal): void {
            foreach ($attributes as $attribute) {
                $relation = strstr($attribute, '.', before_needle: true);

                if ($relation === false) {
                    $holding->orWhereLike($attribute, "%{$literal}%");
                } else {
                    $column = substr($attribute, strlen($relation) + 1);
                    $holding->orWhereHas($relation, static fn (Builder $parts) => $parts->whereLike($column, "%{$literal}%"));
                }
            }
        });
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
}
