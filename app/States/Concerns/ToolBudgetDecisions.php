<?php

declare(strict_types=1);

namespace App\States\Concerns;

use App\Agents\Data\AgentText;
use App\Agents\Inputs\FileEditRequested;
use App\Agents\Inputs\ShellCommandRequested;
use App\Agents\Inputs\ToolRequested;
use App\Drivers\Hooks\ToolBudgetDecider;
use App\States\Decisions\Decision;

/**
 * The hooks of a state that lets the agent work until its tool budget runs out: a read-only call always passes, any
 * other call is refused with the state's words once the agent must act now.
 *
 * @phpstan-require-implements \App\States\Inputs\Contracts\HookHandler
 */
trait ToolBudgetDecisions
{
    public function onShellCommandRequested(ShellCommandRequested $input): Decision
    {
        return ToolBudgetDecider::reply(! $input->isReadOnly() && $this->mustActNow(), $this->actNowText(...));
    }

    public function onToolRequested(ToolRequested $input): Decision
    {
        return ToolBudgetDecider::reply(! $input->isReadOnly() && $this->mustActNow(), $this->actNowText(...));
    }

    public function onFileEditRequested(FileEditRequested $input): Decision
    {
        return ToolBudgetDecider::reply($this->mustActNow(), $this->actNowText(...));
    }

    /**
     * Whether the budget ran out, so the agent must do what the state waits for before anything else.
     */
    abstract private function mustActNow(): bool;

    /**
     * The words that notify the agent to act now.
     */
    abstract private function actNowText(): AgentText;
}
