<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use Domain\Tasks\Enums\TaskStatus;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * Who works on a task's run, as an agent's list gives it.
 *
 * @deprecated
 */
final class TaskExecutionData extends Data
{
    public function __construct(
        public readonly string $actorType,
        #[Ulid]
        public readonly string $actorId,
        public readonly string|null $actorLabel,
        public readonly int $runNumber,
        public readonly TaskStatus $status,
    ) {}

    /**
     * The run as one line of text.
     */
    public function label(): string
    {
        return "run {$this->runNumber} by ".($this->actorLabel
            ?? "{$this->actorType} {$this->actorId}").", {$this->status->value}";
    }
}
