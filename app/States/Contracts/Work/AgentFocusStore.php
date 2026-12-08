<?php

declare(strict_types=1);

namespace App\States\Contracts\Work;

use App\Actors\ActorReference;

/**
 * What each agent focuses on, one record at a time: the work its state stack holds on top.
 */
interface AgentFocusStore
{
    /**
     * Moves the agent's focus to the record; a record already in its focus is left as it is.
     */
    public function focus(ActorReference $agent, Focusable $focusable): void;

    /**
     * Takes the record out of the agent's focus; an agent focused on something else is left as it is.
     */
    public function clearFocus(ActorReference $agent, Focusable $focusable): void;
}
