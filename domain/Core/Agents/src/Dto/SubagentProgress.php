<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Dto\NativeSubagentReport;
use App\Engine\Sessions\Resources\DriverRunHookCallResource;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\Enums\SubagentStatus;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Agents\Models\NativeOccurrence;

/**
 * How far a subagent is: its status, the work it was given, the tool it used last, its result, and when it started and
 * last changed.
 */
final class SubagentProgress extends JournalDto
{
    /**
     * @param  SubagentStatus  $status
     * @param  Option<string>  $title  a few words for its work; none for one that was given none
     * @param  Option<string>  $work  the whole text of its work
     * @param  Option<DriverRunHookCallResource>  $newestTool
     * @param  Option<string>  $result  what it wrote when it was done
     * @param  CarbonImmutable  $startedAt
     * @param  CarbonImmutable  $changedAt
     */
    public function __construct(
        public readonly SubagentStatus $status,
        public readonly Option $title,
        public readonly Option $work,
        public readonly Option $newestTool,
        public readonly Option $result,
        public readonly CarbonImmutable $startedAt,
        public readonly CarbonImmutable $changedAt,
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
            $report->newestTool,
            $result,
            $occurrence->created_at->toImmutable(),
            $occurrence->updated_at->toImmutable(),
        );
    }

    /**
     * The progress of a journal subagent on its assignment: done once it wrote the newest message of their inbox.
     */
    public static function ofJournal(AgentAssignment $assignment, bool $isWorking): self
    {
        $result = $assignment->result()->filterNot(static fn (): bool => $isWorking);
        $work = new Some($assignment->message->body);
        $changedAt = $assignment->newestMessage->created_at ?? $assignment->created_at;

        return new self(
            self::journalStatusOf($assignment, $isWorking),
            new None(),
            $work,
            new None(),
            $result,
            $assignment->created_at->toImmutable(),
            $changedAt->toImmutable(),
        );
    }

    /**
     * The status of a journal subagent: finished once it is still and wrote the newest message.
     */
    private static function journalStatusOf(AgentAssignment $assignment, bool $isWorking): SubagentStatus
    {
        if ($isWorking) {
            return SubagentStatus::Running;
        }

        if ($assignment->result()->isDefined()) {
            return SubagentStatus::Finished;
        }

        return SubagentStatus::Waiting;
    }

    /**
     * Whether it works now.
     */
    public function isRunning(): bool
    {
        return $this->status->is(SubagentStatus::Running);
    }

    /**
     * Whether it stopped before it was done.
     */
    public function isInterrupted(): bool
    {
        return $this->status->is(SubagentStatus::Interrupted);
    }

    /**
     * Whether it is done.
     */
    public function isFinished(): bool
    {
        return $this->status->is(SubagentStatus::Finished);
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
