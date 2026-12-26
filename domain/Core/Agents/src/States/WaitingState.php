<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\JournalTool;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Events\BackgroundProcessEnded;
use App\Engine\Shell\Events\ProcessStopFailed;
use App\Engine\Shell\Models\Process;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Concerns\HasNoToolRules;
use App\Engine\States\Contracts\ToolRuleSource;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StateResponse;
use Domain\Core\Agents\Events\AgentProcessesStopped;
use Domain\Core\Agents\Events\AgentWaitEnded;
use Domain\Core\Agents\Mcp\Tools\AwaitProcessTool;
use Generator;
use Override;

/**
 * An agent waiting for a background process it started: it may end its turn until the process ends, and is notified of
 * that end as of the end of any process it started. The wait lasts until the agent goes on with that notice.
 */
#[State(Actor::class, 'agents.waiting', uniqueBy: new Some(['processId']))]
final class WaitingState extends ActorState implements ToolRuleSource
{
    use HasNoToolRules;

    /**
     * The id of the process the agent waits for.
     */
    public string $processId;

    /**
     * The name the agent gave the process.
     */
    public string $title;

    /**
     * The inbox the agent worked in when it began to wait; none outside one.
     *
     * @var Option<string>
     */
    public Option $inboxId;

    /**
     * Whether the process ended, which the agent still has to be told.
     */
    public bool $hasProcessEnded = false;

    /**
     * Whether the agent went on after the process ended.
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
     * Whether the agent waits in this inbox for the process, or for the news of its end.
     */
    public function isWaitingIn(string $inboxId): bool
    {
        return ! $this->isDone && $this->inboxId->select($inboxId)->isDefined();
    }

    // ----------[ Lifecycle ]----------

    /**
     * Sees whether the process ended just before the wait began, as its end is reported only once; the end of one that
     * could not be stopped may never come.
     *
     * @return list<never>
     */
    #[Override]
    public function onEnter(): array
    {
        $this->hasProcessEnded = $this->isProcessGone();

        return [];
    }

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
     * Lets the agent end its turn while the process runs, or while the news of its end is still on its way.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, StateResponse>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): Generator
    {
        yield StateResponse::allow();
    }

    /**
     * Ends the wait with the prompt that comes after the end of the process.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(HookCall $call): array
    {
        return $this->goOn();
    }

    /**
     * Ends the wait when the agent works on after the end of the process.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::ToolRequested, includesSubagents: false)]
    public function onToolRequested(HookCall $call): array
    {
        return $this->goOn();
    }

    /**
     * Ends the wait when a tool of the agent finished after the end of the process; not when that is the tool that began
     * the wait, as the process may end while it answers.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::ToolFinished, includesSubagents: false)]
    public function onToolFinished(HookCall $call): array
    {
        if ($call->toolName->filter(self::beginsWait(...))->isDefined()) {
            return [];
        }

        return $this->goOn();
    }

    // ----------[ Events ]----------

    /**
     * Notes that the process ended; the wait goes on until the agent does.
     *
     * @param  BackgroundProcessEnded  $event
     * @return list<never>
     */
    #[ForActor('actorId')]
    public function onBackgroundProcessEnded(BackgroundProcessEnded $event): array
    {
        if ($event->processId === $this->processId) {
            $this->hasProcessEnded = true;
        }

        return [];
    }

    /**
     * Takes a stop of all processes of the agent for the end of the process, as that stop gives one notice.
     *
     * @param  AgentProcessesStopped  $event
     * @return list<never>
     */
    #[ForActor('actorId')]
    public function onAgentProcessesStopped(AgentProcessesStopped $event): array
    {
        if (array_key_exists($this->processId, $event->labels)) {
            $this->hasProcessEnded = true;
        }

        return [];
    }

    /**
     * Takes a stop that failed for the end of the process, as its true end may never come.
     *
     * @param  ProcessStopFailed  $event
     * @return list<never>
     */
    #[ForActor('actorId')]
    public function onProcessStopFailed(ProcessStopFailed $event): array
    {
        if ($event->processId === $this->processId) {
            $this->hasProcessEnded = true;
        }

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * Ends the wait once the process ended, also when the news of its end never came.
     *
     * @return list<never>
     */
    private function goOn(): array
    {
        $this->isDone = $this->hasProcessEnded || $this->isProcessGone();

        return [];
    }

    /**
     * Whether the process ended, or could not be stopped, so that its true end may never come.
     */
    private function isProcessGone(): bool
    {
        return Process::findById($this->processId)->filter(self::hasNoEndToCome(...))->isDefined();
    }

    /**
     * Whether nothing more is heard of the process.
     */
    private static function hasNoEndToCome(Process $process): bool
    {
        return ! $process->status->isPending() || $process->stop_failed_at->isDefined();
    }

    /**
     * Whether the tool is the one an agent says with that it waits.
     */
    private static function beginsWait(string $toolName): bool
    {
        return JournalTool::isNamed($toolName) && JournalTool::nameOf($toolName) === AwaitProcessTool::NAME;
    }
}
