<?php

declare(strict_types=1);

namespace App\Deprecated\States;

use App\Deprecated\States\Contracts\Work\BaseState;
use App\Deprecated\States\Contracts\Work\SubjectState;
use App\Deprecated\States\Contracts\Work\UniqueState;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\References\SubjectReference;
use App\Deprecated\States\StartPayloads\SessionStart;
use App\Deprecated\States\AgentState;

/**
 * @deprecated
 */
abstract class SessionRootState extends AgentState implements BaseState, SubjectState, UniqueState
{
    protected readonly StackTarget $target;

    /**
     * The base state of the session the start opened.
     */
    public function __construct(SessionStart $start)
    {
        $this->target = $start->target;
    }

    final public function subject(): SubjectReference
    {
        return new SubjectReference($this->target->sessionId, 0);
    }
}
