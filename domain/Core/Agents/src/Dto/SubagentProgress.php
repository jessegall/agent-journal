<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Dto\NativeSubagentReport;
use App\Http\Enums\IconStatus;
use App\Http\Enums\StateTone;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\Enums\SubagentStatus;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Agents\Models\NativeOccurrence;

/**
 * How far a subagent is: its status, the work it was given, the sort of tool it uses now, its result, and when it
 * started and last changed.
 */
final class SubagentProgress extends JournalDto
{
    /**
     * @param  SubagentStatus  $status
     * @param  Option<string>  $title  a few words for its work; none for one that was given none
     * @param  Option<string>  $work  the whole text of its work
     * @param  Option<ToolType>  $currentTool  none while it uses no tool
     * @param  Option<string>  $result  what it wrote when it was done
     * @param  CarbonImmutable  $startedAt  when it took up the job it is on, not its first start
     * @param  CarbonImmutable  $changedAt
     * @param  Option<SubagentWait>  $waitingFor
     */
    public function __construct(
        public readonly SubagentStatus $status,
        public readonly Option $title,
        public readonly Option $work,
        public readonly Option $currentTool,
        public readonly Option $result,
        public readonly CarbonImmutable $startedAt,
        public readonly CarbonImmutable $changedAt,
        public readonly Option $waitingFor = new None(),
    ) {}

    /**
     * The progress of a native child, as the hook calls of its host report it.
     */
    public static function ofNative(NativeOccurrence $occurrence, NativeSubagentReport $report): self
    {
        $isFinished = $occurrence->isFinished();
        $result = $report->result->filter(static fn (): bool => $isFinished);

        return new self(
            SubagentStatus::ofNative($occurrence->status),
            $report->title,
            $report->work,
            $report->currentTool,
            $result,
            $occurrence->started_at,
            $occurrence->updated_at->toImmutable(),
        );
    }

    /**
     * The progress of a journal subagent on its assignment.
     *
     * @param  AgentAssignment  $assignment
     * @param  SubagentStatus  $status
     * @param  CarbonImmutable  $changedAt
     * @param  Option<SubagentWait>  $waitingFor
     * @return self
     */
    public static function ofJournal(
        AgentAssignment $assignment,
        SubagentStatus $status,
        CarbonImmutable $changedAt,
        Option $waitingFor,
    ): self {
        $result = $assignment->result()->filter(static fn (): bool => $status->is(SubagentStatus::Finished));

        return new self(
            $status,
            new None(),
            $assignment->brief(),
            new None(),
            $result,
            $assignment->jobStartedAt(),
            $changedAt,
            $waitingFor,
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
     * The status words wherever the subagent is shown.
     */
    public function label(): string
    {
        return $this->waitingFor
            ->map(static fn (SubagentWait $wait): string => $wait->words)
            ->getOrElse($this->status->label());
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
        return $this->status->is(SubagentStatus::Running);
    }

    /**
     * Whether it goes on only once a user answered.
     */
    public function waitsForUser(): bool
    {
        return $this->waitingFor->filter(static fn (SubagentWait $wait): bool => $wait->isForUser)->isDefined();
    }

    /**
     * Whether it is done.
     */
    public function isFinished(): bool
    {
        return $this->status->is(SubagentStatus::Finished);
    }

    /**
     * Whether its parent has to hear of it: it ended without a report, or starts or works without a sign since then.
     */
    public function needsNotice(CarbonImmutable $silentSince): bool
    {
        if ($this->status->isOneOf(SubagentStatus::Stopped, SubagentStatus::Interrupted)) {
            return true;
        }

        $isAtWork = $this->status->isOneOf(SubagentStatus::Starting, SubagentStatus::Running);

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
