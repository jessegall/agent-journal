<?php

declare(strict_types=1);

namespace App\Deprecated\States;

use App\Agents\Models\AgentStackRecord;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\AgentStack;

/**
 * One target's stack during an attempt: its locked row, the stack as the row holds it, and the stack with every push
 * prepared so far.
 *
 * @deprecated
 */
final readonly class WorkingStack
{
    public function __construct(
        public StackTarget $target,
        public AgentStackRecord $record,
        public AgentStack $saved,
        public AgentStack $current,
    ) {}

    public function with(AgentStack $current): self
    {
        return new self($this->target, $this->record, $this->saved, $current);
    }
}
