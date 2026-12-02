<?php

declare(strict_types=1);

namespace App\States;

use App\Models\Agents\AgentStackRow;
use App\States\Data\StackTarget;

/**
 * One target's stack during an attempt: its locked row, the stack as the row holds it, and the stack with every push
 * prepared so far.
 */
final readonly class WorkingStack
{
    public function __construct(
        public StackTarget $target,
        public AgentStackRow $row,
        public AgentStack $saved,
        public AgentStack $current,
    ) {}

    public function with(AgentStack $current): self
    {
        return new self($this->target, $this->row, $this->saved, $current);
    }
}
