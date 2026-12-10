<?php

declare(strict_types=1);

namespace App\States;

use App\States\Contracts\Work\BaseState;
use App\States\Contracts\Work\SubjectState;
use App\States\Contracts\Work\UniqueState;
use App\States\Data\StackTarget;
use App\States\References\SubjectReference;
use App\States\StartPayloads\SessionStart;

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
