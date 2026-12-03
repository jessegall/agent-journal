<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use Domain\Tasks\Enums\TaskStatus;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * Who works on a task now, apart from who holds it: the actor and its label (null when the caller may not see that
 * agent's name), the run, how that run stands, and whether it runs now: a started current run with a live claim.
 */
final class TaskExecution extends Data
{
    /**
     * @param  Option<string>  $focusedBy  the name of the agent whose focus the task is in
     */
    public function __construct(
        public readonly string $actorType,
        #[Ulid]
        public readonly string $actorId,
        public readonly string|null $actorLabel,
        public readonly int $runNumber,
        public readonly TaskStatus $status,
        public readonly bool $isRunningNow,
        public readonly Option $focusedBy,
    ) {}
}
