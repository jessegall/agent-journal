<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use App\Engine\Data\JournalData;
use Domain\Tasks\Contracts\TaskContract;
use Domain\Tasks\Enums\TaskStatus;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The share of a plan or phase that is done or in testing. A cancelled task counts in none of the three numbers.
 */
#[TypeScript]
final class PlanProgressData extends JournalData
{
    /**
     * The progress shown wherever a plan or phase gives its task counts.
     */
    #[Computed]
    public string $line {
        get => $this->describe();
    }

    public function __construct(
        public readonly int $done,
        public readonly int $testing,
        public readonly int $total,
    ) {}

    /**
     * Counts the tasks that were done or still are to be done; a cancelled one is neither.
     *
     * @param  array<array-key, TaskContract>  $tasks
     * @return self
     */
    public static function ofTasks(array $tasks): self
    {
        $statuses = array_map(static fn (TaskContract $task): string => $task->status->value, $tasks);
        $counts = array_count_values($statuses);
        $cancelled = $counts[TaskStatus::Cancelled->value] ?? 0;

        return new self(
            $counts[TaskStatus::Completed->value] ?? 0,
            $counts[TaskStatus::Testing->value] ?? 0,
            count($tasks) - $cancelled,
        );
    }

    /**
     * Formats the counts, leaving out Testing when there are no tasks in it.
     */
    private function describe(): string
    {
        if ($this->total === 0) {
            return __('plans.progress_line.no_tasks');
        }

        $counts = [
            'done' => $this->done,
            'testing' => $this->testing,
            'total' => $this->total,
        ];

        $text = $this->testing > 0 ? 'plans.progress_line.with_testing' : 'plans.progress_line.done';

        return __($text, $counts);
    }
}
