<?php

declare(strict_types=1);

namespace App\Deprecated\States\Contracts;

use App\Deprecated\States\AgentState;
use App\Deprecated\States\Exceptions\StartPayloadRefused;
use App\Deprecated\States\Contracts\StartPayload;

/**
 * Makes a new state from what it starts from, the one way a domain builds a state to push.
 *
 * @deprecated
 */
interface StateBuilder
{
    /**
     * The new state the payload starts: the one registered state class whose constructor takes it.
     *
     * @throws StartPayloadRefused when no state, or more than one, takes the payload
     */
    public function make(StartPayload $payload): AgentState;

    /**
     * @template TState of AgentState
     *
     * @param  class-string<TState>  $class
     * @return TState
     */
    public function makeAs(string $class, StartPayload $payload): AgentState;
}
