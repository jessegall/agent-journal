<?php

declare(strict_types=1);

namespace App\Engine\Domains\Concerns;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * The search scope of a model whose rows are found by the words of one column, the column its WORDS_COLUMN constant
 * names.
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
}
