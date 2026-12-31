<?php

declare(strict_types=1);

namespace App\Engine\Search\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;

/**
 * A record that a search leaves out for some viewers who may still open it.
 *
 * @phpstan-require-extends RootModel
 */
interface SearchLimitedRecord
{
    /**
     * Leaves out of the search what the viewer is not to find.
     *
     * @param  ModelQuery<RootModel&static>  $query
     * @param  Actor  $viewer
     * @return void
     */
    public static function limitSearch(ModelQuery $query, Actor $viewer): void;
}
