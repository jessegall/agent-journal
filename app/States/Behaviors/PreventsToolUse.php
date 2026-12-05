<?php

declare(strict_types=1);

namespace App\States\Behaviors;

use App\Agents\Data\AgentText;
use App\Agents\Inputs\FileEditRequested;
use App\Agents\Inputs\ShellCommandRequested;
use App\Agents\Inputs\ToolRequested;
use App\States\Decisions\Decision;
use Closure;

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

    public function onFileEditRequested(FileEditRequested $input): Decision
    {
        return $this->judge($input);
    }

    public function onShellCommandRequested(ShellCommandRequested $input): Decision
    {
        return $this->judge($input);
    }

    public function onToolRequested(ToolRequested $input): Decision
    {
        return $this->judge($input);
    }

    // ----------[ Internals ]----------

    private function judge(FileEditRequested|ShellCommandRequested|ToolRequested $input): Decision
    {
        if (($this->passes)($input) || ($this->remaining)() > 0) {
            return Decision::delegate();
        }

        return Decision::deny(($this->refusal)());
    }
}
