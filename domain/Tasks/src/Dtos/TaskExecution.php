<?php

declare(strict_types=1);

namespace Domain\Tasks\Dtos;

use Domain\Tasks\Data\TaskExecutionData;
use PhpOption\Option;
use Spatie\LaravelData\Dto;

/**
 * Who works on a task now, apart from who holds it: the actor and its label (null when the caller may not see that
 * agent's name), the run, how that run stands, and whether it runs now: a started task an actor holds.
 *
 * @deprecated
 */
final class TaskExecution extends Dto
{
    /**
     * @param  Option<string>  $focusedBy  the name of the agent whose focus the task is in
     */
    public function __construct(
        public readonly TaskExecutionData $run,
        public readonly bool $isRunningNow,
        public readonly Option $focusedBy,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function fields(): array
    {
        return $this->run->toArray();
    }
}
