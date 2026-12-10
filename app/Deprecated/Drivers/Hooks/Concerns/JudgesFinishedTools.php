<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Hooks\Concerns;

use App\Deprecated\Drivers\Hooks\Dtos\HookPayload;
use App\Deprecated\Drivers\Hooks\Enums\ToolOutcome;
use App\Deprecated\Drivers\Hooks\GuardedCall;
use App\Deprecated\Drivers\Hooks\JournalToolCall;
use App\Deprecated\Support\Inputs\Data\HookIdentity;

/**
 * A driver adapter's answer to a finished tool call: the journal's own tools are journal calls, any other is judged.
 * Each driver declares which of its tools are the journal's.
 *
 * @deprecated
 */
trait JudgesFinishedTools
{
    abstract private function callsJournalTools(HookPayload $hookInput): bool;

    private function finishedToolCall(
        HookPayload $hookInput,
        HookIdentity $hook,
        ToolOutcome $outcome,
    ): JournalToolCall|GuardedCall {
        if ($this->callsJournalTools($hookInput)) {
            return JournalToolCall::finished();
        }

        return GuardedCall::forFinishedTool($hook, $hookInput, $outcome);
    }
}
