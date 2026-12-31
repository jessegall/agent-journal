<?php

declare(strict_types=1);

namespace Domain\Delegation\Contracts;

use App\Engine\Options\Option;
use App\Engine\States\ActorState;
use Domain\Delegation\Jobs\RequestChildStart;

/**
 * A source of the state that waits for a requested child agent to be started.
 */
interface ChildStartStateSource
{
    /**
     * The state that waits for the request; none when nothing waits on it any more.
     *
     * @param  RequestChildStart  $request
     * @return Option<class-string<ActorState>>
     */
    public function stateFor(RequestChildStart $request): Option;
}
