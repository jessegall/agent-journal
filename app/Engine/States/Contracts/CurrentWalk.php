<?php

declare(strict_types=1);

namespace App\Engine\States\Contracts;

use App\Engine\Options\Option;

/**
 * Which walk of a stack runs now, for what the states of one walk may read together.
 */
interface CurrentWalk
{
    /**
     * The number of the walk that runs, which no other walk of the request has; none between walks.
     *
     * @return Option<int>
     */
    public function number(): Option;
}
