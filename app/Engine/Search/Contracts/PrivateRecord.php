<?php

declare(strict_types=1);

namespace App\Engine\Search\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;

/**
 * A searched record that belongs to some users alone, so another user never finds it.
 *
 * @phpstan-require-extends RootModel
 */
interface PrivateRecord
{
    /**
     * Keeps the records the viewer may see.
     *
     * @param  ModelQuery<RootModel&static>  $query
     * @param  Actor  $viewer
     * @return void
     */
    public static function limitToViewer(ModelQuery $query, Actor $viewer): void;
}
