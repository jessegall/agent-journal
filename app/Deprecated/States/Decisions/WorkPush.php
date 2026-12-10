<?php

declare(strict_types=1);

namespace App\Deprecated\States\Decisions;

use App\Deprecated\States\AgentState;
use App\Deprecated\States\Contracts\Work\StackWork;
use App\Deprecated\States\Contracts\Work\UniqueSubjectState;
use App\Deprecated\States\Enums\PushMode;
use App\Deprecated\Support\Data\RecordIdentity;

/**
 * @deprecated
 */
final readonly class WorkPush implements StackWork
{
    public function __construct(
        public AgentState&UniqueSubjectState $state,
        public PushMode $mode,
    ) {}

    public function matches(RecordIdentity $subject): bool
    {
        return $this->state->stateSubject()->isSameAs($subject);
    }
}
