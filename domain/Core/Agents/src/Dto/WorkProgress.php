<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Subagents\NativeSubagentReport;
use App\Http\Enums\IconStatus;
use App\Http\Enums\StateTone;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\Enums\StoppedBecause;
use Domain\Core\Agents\Enums\WorkStatus;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Agents\Models\NativeOccurrence;

/**
 * How far a child agent is: its status, the work it was given, the sort of tool it uses now, its result, and when it
 * started and last changed.
 */
final class WorkProgress extends JournalDto
{
    /**
     * @param  WorkStatus  $status
     * @param  Option<string>  $title  a few words for its work; none for one that was given none
     * @param  Option<string>  $work  the whole text of its work
     * @param  Option<ToolType>  $currentTool  none while it uses no tool
     * @param  Option<string>  $result  what it wrote when it was done
     * @param  CarbonImmutable  $startedAt  when it took up the job it is on, not its first start
     * @param  CarbonImmutable  $changedAt
     * @param  Option<WorkWait>  $waitingFor
     * @param  Option<StoppedBecause>  $stoppedBecause  none unless its status is stopped
     */
    public function __construct(
        public readonly WorkStatus $status,
        public readonly Option $title,
        public readonly Option $work,
        public readonly Option $currentTool,
        public readonly Option $result,
        public readonly CarbonImmutable $startedAt,
        public readonly CarbonImmutable $changedAt,
        public readonly Option $waitingFor = new None(),
        public readonly Option $stoppedBecause = new None(),
    ) {}

    /**
     * The progress of a native child, as the hook calls of its host report it.
     */
    public static function ofNative(NativeOccurrence $occurrence, NativeSubagentReport $report): self
    {
        $isFinished = $occurrence->isFinished();
        $result = $report->result->filter(static fn (): bool => $isFinished);

        return new self(
            WorkStatus::ofNative($occurrence->status),
            $report->title,
            $report->work,
            $report->currentTool,
            $result,
            $occurrence->started_at,
            $occurrence->updated_at->toImmutable(),
        );
    }

    /**
     * The progress of a journal child agent on its assignment.
     *
     * @param  AgentAssignment  $assignment
     * @param  WorkStatus  $status
     * @param  CarbonImmutable  $changedAt
     * @param  Option<WorkWait>  $waitingFor
     * @param  Option<string>  $report  the report that answers the work
     * @param  Option<StoppedBecause>  $stoppedBecause
     * @return self
     */
    public static function ofJournal(
        AgentAssignment $assignment,
        WorkStatus $status,
        CarbonImmutable $changedAt,
        Option $waitingFor,
        Option $report,
        Option $stoppedBecause,
    ): self {
        $result = $report->filter(static fn (): bool => $status->is(WorkStatus::Finished));

        return new self(
            $status,
            new None(),
            $assignment->brief(),
            new None(),
            $result,
            $assignment->jobStartedAt(),
            $changedAt,
            $waitingFor,
            $stoppedBecause,
        );
    }

    /**
     * The progress while it uses a tool of the type.
     */
    public function usingTool(ToolType $type): self
    {
        return clone ($this, ['currentTool' => new Some($type)]);
    }

    /**
     * The status words wherever the child agent is shown.
     */
    public function label(): string
    {
        $stopped = $this->stoppedBecause->map(static fn (StoppedBecause $why): string => __(
            'agents.work_status.label.stopped_because',
            ['reason' => $why->words()],
        ));

        return $this->waitingFor
            ->map(static fn (WorkWait $wait): string => $wait->words)
            ->orElse($stopped)
            ->getOrElse($this->status->label());
    }

    /**
     * The agent it waits for, which its status words name; none when it waits for no agent.
     *
     * @return Option<string>
     */
    public function awaitedAgentId(): Option
    {
        return $this->waitingFor->flatMap(static fn (WorkWait $wait): Option => $wait->agentId);
    }

    /**
     * The state its icon shows: Waiting only while a user has to answer it.
     */
    public function iconStatus(): IconStatus
    {
        if ($this->waitsForUser()) {
            return IconStatus::Waiting;
        }

        return $this->status->iconStatus();
    }

    /**
     * The tone its state badge shows in: the one of a warning only while a user has to answer it.
     */
    public function tone(): StateTone
    {
        if ($this->waitsForUser()) {
            return StateTone::Warn;
        }

        return $this->status->tone();
    }

    /**
     * Whether it works now.
     */
    public function isRunning(): bool
    {
        return $this->status->is(WorkStatus::Running);
    }

    /**
     * Whether it goes on only once a user answered.
     */
    public function waitsForUser(): bool
    {
        return $this->waitingFor->filter(static fn (WorkWait $wait): bool => $wait->isForUser)->isDefined();
    }

    /**
     * Whether it is done.
     */
    public function isFinished(): bool
    {
        return $this->status->is(WorkStatus::Finished);
    }

    /**
     * Whether its parent has to hear of it: it ended without a report, or starts or works without a sign since then.
     */
    public function needsNotice(CarbonImmutable $silentSince): bool
    {
        if ($this->status->isOneOf(WorkStatus::Stopped, WorkStatus::Interrupted)) {
            return true;
        }

        $isAtWork = $this->status->isOneOf(WorkStatus::Starting, WorkStatus::Running);

        return $isAtWork && $this->changedAt->isBefore($silentSince);
    }

    /**
     * How many whole minutes it worked, or works by now.
     */
    public function minutes(): int
    {
        $end = $this->isRunning() ? CarbonImmutable::now() : $this->changedAt;

        return (int) $this->startedAt->diffInMinutes($end);
    }
}
