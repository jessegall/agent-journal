<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Events\ShellSegmentStopped;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\ContextLine;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StateResponse;
use Domain\Core\Agents\Events\AgentWaitEnded;
use Domain\Core\Agents\Jobs\ReplyToNotice;
use Generator;
use Override;

/**
 * An agent waiting for a command it started: it may end its turn, and it gets a notice, or a new turn, when the command
 * ends.
 */
#[State(Actor::class, 'agents.waiting', uniqueBy: new Some(['segmentId']))]
final class WaitingState extends ActorState
{
    /**
     * The id of the wrapped segment the agent waits for.
     */
    public string $segmentId;

    /**
     * The command as the agent wrote it.
     */
    public string $command;

    /**
     * The agent's few words on what the command does.
     */
    public string $title;

    /**
     * The inbox the agent worked in when it began to wait; none outside one.
     *
     * @var Option<string>
     */
    public Option $inboxId;

    /**
     * Whether the agent's turn ended while it waited.
     */
    public bool $isTurnOver = false;

    /**
     * Whether the command ended.
     */
    public bool $hasStopped = false;

    /**
     * The command's exit code, once it ended.
     */
    public int $exitCode = 0;

    /**
     * Whether the wait is over.
     */
    public bool $isDone = false;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return $this->isDone;
    }

    /**
     * Whether the command in this inbox is still running.
     */
    public function isWaitingIn(string $inboxId): bool
    {
        return ! $this->isDone && ! $this->hasStopped && $this->inboxId->select($inboxId)->isDefined();
    }

    // ----------[ Lifecycle ]----------

    /**
     * @return Generator<mixed, AgentWaitEnded>
     */
    #[Override]
    public function onExit(): Generator
    {
        yield new AgentWaitEnded($this->actorId);
    }

    // ----------[ Hooks ]----------

    /**
     * Ends the wait as a new turn begins: the command ended, or a message came in.
     *
     * @param  HookCall  $call
     * @return iterable<never>
     */
    #[Hook(HookType::SessionStarted)]
    public function onSessionStarted(HookCall $call): iterable
    {
        $this->isDone = true;

        return [];
    }

    /**
     * Ends the wait when the agent resumes its session for a new turn.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::SessionResumed)]
    public function onSessionResumed(HookCall $call): array
    {
        $this->isDone = true;

        return [];
    }

    /**
     * Adds a notice that the command ended to the next tool the agent uses while it still works.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine>
     */
    #[Hook(HookType::ToolFinished, includesSubagents: false)]
    public function onToolFinished(HookCall $call): Generator
    {
        if (! $this->hasStopped) {
            return;
        }

        $this->isDone = true;

        yield new ContextLine($this->notice());
    }

    /**
     * Lets the agent end its turn while the command runs; once it ended, keeps the agent working to read it.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, StateResponse>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): Generator
    {
        if ($this->hasStopped) {
            $this->isDone = true;

            yield StateResponse::deny($this->notice());

            return;
        }

        $this->isTurnOver = true;

        yield StateResponse::allow();
    }

    // ----------[ Events ]----------

    /**
     * Records that the command ended, and starts a new turn in the same inbox when the agent's turn is over.
     *
     * @param  ShellSegmentStopped  $event
     * @return Generator<mixed, ReplyToNotice>
     */
    public function onShellSegmentStopped(ShellSegmentStopped $event): Generator
    {
        $isAnotherSegment = $event->segmentId !== $this->segmentId;

        if ($isAnotherSegment) {
            return;
        }

        $this->hasStopped = true;
        $this->exitCode = $event->exitCode;

        if (! $this->isTurnOver) {
            return;
        }

        $this->isDone = true;

        foreach ($this->inboxId as $inboxId) {
            yield new ReplyToNotice($this->actorId, $inboxId, $this->notice());
        }
    }

    // ----------[ Internals ]----------

    /**
     * What the agent reads when the command it waited for ended.
     */
    private function notice(): string
    {
        return __('agents.prompts.command_ended', [
            'title' => $this->title,
            'command' => $this->command,
            'exit_code' => $this->exitCode,
        ]);
    }
}
