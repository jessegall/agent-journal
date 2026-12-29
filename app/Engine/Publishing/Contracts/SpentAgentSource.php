<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Contracts;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Names the agents that can work no more, which a review of changes leaves out.
 */
interface SpentAgentSource
{
    /**
     * The query for the ids of those agents' actors, which a list leaves out inside its own query.
     *
     * @return Builder<covariant Model>
     */
    public function spentActorIds(): Builder;
}
