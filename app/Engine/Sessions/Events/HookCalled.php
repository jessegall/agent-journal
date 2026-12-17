<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\ShellCall;
use App\Engine\States\Enums\HookType;
use PhpOption\Option;

/**
 * A running program called one of its hooks: the run, its actor, the record it works for, the hook, its tool, the
 * shell command when the tool is the shell, the folder the run works in, the id the journal saved the call under and
 * what it decided.
 */
final readonly class HookCalled implements DriverRunEvent
{
    /**
     * @param  string  $runId
     * @param  string  $actorId
     * @param  string  $subject
     * @param  string  $event
     * @param  string  $toolName
     * @param  Option<ShellCall>  $shell
     * @param  Option<string>  $detail  the few words of the tool's input that say what the call does
     * @param  Option<string>  $toolUseId  the id the driver gave the tool call, for any tool; it may be reused
     * @param  Option<string>  $response  the text the tool answered with, once it answered
     * @param  Option<string>  $workingFolder  the folder the run works in, when it is known
     * @param  string  $hookId  the id the journal saved the call under
     * @param  HookDecision  $decision
     * @param  bool  $wasStopped  whether someone had asked the run to stop when the call came
     * @param  bool  $isAfterCompaction  whether the call starts a session again right after a compaction
     */
    public function __construct(
        public string $runId,
        public string $actorId,
        public string $subject,
        public string $event,
        public string $toolName,
        public Option $shell,
        public Option $detail,
        public Option $toolUseId,
        public Option $response,
        public Option $workingFolder,
        public string $hookId,
        public HookDecision $decision,
        public bool $wasStopped,
        public bool $isAfterCompaction,
        public string $turnId = '',
    ) {}

    /**
     * Whether the agent requests to use a tool with this call.
     */
    public function isToolRequest(): bool
    {
        return HookType::tryFrom($this->event)->is(HookType::ToolRequested);
    }

    /**
     * Whether the call reports that a tool finished.
     */
    public function isToolFinish(): bool
    {
        return HookType::ToolFinished->is(HookType::tryFrom($this->event));
    }
}
