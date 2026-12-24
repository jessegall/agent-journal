<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Contracts;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Names agents the journal uses for itself, which no list or total of agents holds and a review of changes shows apart
 * from the user's.
 */
interface InternalAgentSource
{
    /**
     * The query for the ids of those agents' actors, which a list of agents leaves out inside its own query.
     *
     * @return Builder<covariant Model>
     */
    public function internalActorIds(): Builder;
}
