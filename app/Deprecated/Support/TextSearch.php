<?php

declare(strict_types=1);

namespace App\Deprecated\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Narrows a query to rows whose column holds the search words, without regard to case; no search or an empty one
 * keeps every row. The words are matched literally, so % and _ in them are no wildcards.
 *
 * @deprecated
 */
final class TextSearch
{
    /**
     * @param  Builder<covariant Model>  $query
     */
    public static function filter(Builder $query, string $column, string|null $search = null): void
    {
        if (self::hasBlankSearch($search)) {
            return;
        }

        $query->whereLike($column, '%'.self::literal($search).'%', caseSensitive: false);
    }

    /**
     * The words as a LIKE pattern matches them literally: trimmed, with %, _ and the escape character escaped.
     */
    public static function literal(string $search): string
    {
        return addcslashes(trim($search), '%_\\');
    }

    /** @phpstan-assert-if-false !=null $search */
    private static function hasBlankSearch(string|null $search = null): bool
    {
        return $search === null || trim($search) === '';
    }
}
