<?php

declare(strict_types=1);

namespace Domain\Plans\Dto;

use App\Engine\Data\JournalDto;

/**
 * A phase to write into a plan, with its tasks in their order.
 */
final class PlannedPhase extends JournalDto
{
    /**
     * @param  string  $title
     * @param  string  $goal  what is true when the phase is done
     * @param  list<PlannedTask>  $tasks
     */
    public function __construct(
        public readonly string $title,
        public readonly string $goal,
        public readonly array $tasks = [],
    ) {}

    /**
     * The phase of plain values, with each task as its title and brief.
     *
     * @param  string  $title
     * @param  string  $goal
     * @param  list<array{title: string, brief: string}>  $tasks
     * @return self
     */
    public static function ofValues(string $title, string $goal, array $tasks = []): self
    {
        return new self($title, $goal, array_map(PlannedTask::ofValues(...), $tasks));
    }
}
