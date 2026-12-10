<?php

declare(strict_types=1);

namespace App\Deprecated\States\Behaviors;

use App\Agents\Dtos\AgentText;
use App\Agents\Inputs\FileEditRequested;
use App\Agents\Inputs\ShellCommandRequested;
use App\Agents\Inputs\ToolRequested;
use App\Deprecated\States\Decisions\StateReplyDecision;
use Closure;
use App\Deprecated\States\Behaviors\Behaviour;

/**
 * @deprecated
 */
final class PreventsToolUse extends Behaviour
{
    /**
     * @param  Closure(): int  $remaining
     * @param  Closure(): AgentText  $refusal
     * @param  Closure(FileEditRequested|ShellCommandRequested|ToolRequested): bool  $passes
     */
    public function __construct(
        private readonly Closure $remaining,
        private readonly Closure $refusal,
        private readonly Closure $passes,
    ) {}

    public static function isReadOnly(FileEditRequested|ShellCommandRequested|ToolRequested $input): bool
    {
        return ! $input instanceof FileEditRequested && $input->isReadOnly();
    }

    // ----------[ Hooks ]----------

    public function onFileEditRequested(FileEditRequested $input): StateReplyDecision
    {
        return $this->judge($input);
    }

    public function onShellCommandRequested(ShellCommandRequested $input): StateReplyDecision
    {
        return $this->judge($input);
    }

    public function onToolRequested(ToolRequested $input): StateReplyDecision
    {
        return $this->judge($input);
    }

    // ----------[ Internals ]----------

    private function judge(FileEditRequested|ShellCommandRequested|ToolRequested $input): StateReplyDecision
    {
        if ($this->canPassTool($input)) {
            return StateReplyDecision::delegate();
        }

        return StateReplyDecision::deny(($this->refusal)());
    }

    private function canPassTool(FileEditRequested|ShellCommandRequested|ToolRequested $input): bool
    {
        return ($this->passes)($input) || ($this->remaining)() > 0;
    }
}
