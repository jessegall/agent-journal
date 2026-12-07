<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\States\Contracts\Work\HeldItem;
use App\States\References\SubjectReference;
use Domain\Tasks\Events\TaskHeld;
use Domain\Tasks\Models\Task;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * One task an agent holds in hand: the run it works on, the assignment it holds the task under, and the tool uses on
 * it since its last log.
 */
final class TaskInHand extends Data implements HeldItem
{
    /**
     * The tool uses on the task after which a log on it is due.
     */
    public const int LOG_DUE_AFTER = 30;

    public function __construct(
        #[Ulid]
        public readonly string $taskId,
        public readonly int $number,
        public int $runNumber,
        public bool $isHeld = true,
        #[Ulid]
        public string|null $holderId = null,
        #[Ulid]
        public string|null $assignmentId = null,
        public int $toolUsesSinceLog = 0,
    ) {}

    public static function of(Task $task): self
    {
        $taskResource = $task->asResource();

        return new self($taskResource->id, $taskResource->number, $taskResource->runNumber);
    }

    public function heldId(): string
    {
        return $this->taskId;
    }

    public function subject(): SubjectReference
    {
        return new SubjectReference($this->taskId, $this->runNumber);
    }

    /**
     * Whether the agent still holds the task: its assignment has not ended and no other actor holds it.
     */
    public function isHeldBy(string $agentId): bool
    {
        return $this->isHeld && ($this->holderId === null || $this->holderId === $agentId);
    }

    /**
     * Takes the run and the assignment the task is now held under.
     */
    public function holdUnder(TaskHeld $event): void
    {
        $this->runNumber = $event->runNumber;
        $this->isHeld = true;
        $this->holderId = $event->holder->id;
        $this->assignmentId = $event->assignmentId;
    }

    /**
     * Lets the task go when the assignment it is held under is among those that ended.
     *
     * @param  list<string>  $assignmentIds
     */
    public function releaseWhenEnded(array $assignmentIds): void
    {
        if ($this->hasCurrentAssignment($assignmentIds)) {
            $this->isHeld = false;
        }
    }

    public function countToolUse(): void
    {
        $this->toolUsesSinceLog++;
    }

    public function isLogDue(): bool
    {
        return $this->toolUsesSinceLog >= self::LOG_DUE_AFTER;
    }

    public function restartLogCount(): void
    {
        $this->toolUsesSinceLog = 0;
    }

    /** @param  array<array-key, mixed>  $assignmentIds */
    private function hasCurrentAssignment(array $assignmentIds): bool
    {
        return in_array($this->assignmentId, $assignmentIds, true);
    }
}
