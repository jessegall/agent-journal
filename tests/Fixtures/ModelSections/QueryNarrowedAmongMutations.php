<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelSections;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A model whose Mutations section holds a method that only narrows a query it is handed.
 */
final class QueryNarrowedAmongMutations extends Model
{
    // ----------[ Mutations ]----------

    public static function limitToViewer(Builder $query): void
    {
        $query->open();
    }
}
