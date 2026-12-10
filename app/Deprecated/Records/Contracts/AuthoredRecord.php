<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Contracts;

use App\Deprecated\Actors\ActorReference;

/**
 * A record one actor made, such as a message, a question or a run.
 *
 * @deprecated
 */
interface AuthoredRecord
{
    /**
     * The actor who made the record; the system actor for a record nobody started.
     */
    public function author(): ActorReference;
}
