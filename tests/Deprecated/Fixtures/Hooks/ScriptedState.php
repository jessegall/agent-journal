<?php

declare(strict_types=1);

namespace Tests\Fixtures\Hooks;

use App\Deprecated\States\Contracts\Work\FinishingState;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\Decisions\StateReplyDecision;
use App\Agents\Inputs\ContextCompacted;
use App\Agents\Inputs\FileEditRequested;
use App\Agents\Inputs\PromptSubmitted;
use App\Agents\Inputs\SessionEnded;
use App\Agents\Inputs\SessionStarted;
use App\Agents\Inputs\ShellCommandRequested;
use App\Agents\Inputs\StopRequested;
use App\Agents\Inputs\ToolFinished;
use App\Agents\Inputs\ToolRequested;

/**
 * A test state that gives the same answer to every hook, a decision or a delegate to pass, and counts how often a hook
 * method was asked.
 */
final class ScriptedState extends AgentState implements FinishingState
{
    public int $requestedCount = 0;

    /**
     * The decision it answers every hook with; a restored one passes every hook on.
     */
    private StateReplyDecision|null $decision = null;

    private bool $hasFinished = false;

    public function __construct(StateReplyDecision $decision, bool $hasFinished = false)
    {
        $this->decision = $decision;
        $this->hasFinished = $hasFinished;
    }

    public static function passing(): self
    {
        return new self(StateReplyDecision::delegate());
    }

    public function isFinished(): bool
    {
        return $this->hasFinished;
    }


    public function onSessionStarted(SessionStarted $input): StateReplyDecision
    {
        return $this->reply();
    }

    public function onPromptSubmitted(PromptSubmitted $input): StateReplyDecision
    {
        return $this->reply();
    }

    public function onShellCommandRequested(ShellCommandRequested $input): StateReplyDecision
    {
        return $this->reply();
    }

    public function onFileEditRequested(FileEditRequested $input): StateReplyDecision
    {
        return $this->reply();
    }

    public function onToolRequested(ToolRequested $input): StateReplyDecision
    {
        return $this->reply();
    }

    public function onStopRequested(StopRequested $input): StateReplyDecision
    {
        return $this->reply();
    }

    public function onContextCompacted(ContextCompacted $input): StateReplyDecision
    {
        return $this->reply();
    }

    public function onToolFinished(ToolFinished $input): StateReplyDecision
    {
        return $this->reply();
    }

    public function onSessionEnded(SessionEnded $input): StateReplyDecision
    {
        return $this->reply();
    }

    private function reply(): StateReplyDecision
    {
        $this->requestedCount++;

        return $this->decision ?? StateReplyDecision::delegate();
    }
}
