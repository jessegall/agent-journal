<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use App\Engine\Data\JournalData;
use Domain\Tasks\Contracts\TaskContract;
use Domain\Tasks\Enums\TaskStatus;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The share of a plan or phase that is done or in testing.
 */
#[TypeScript]
final class PlanProgressData extends JournalData
{
    /**
     * The done count on a card or spoken by the meter.
     */
    #[Computed]
    public string $doneLine {
        get => trans_choice('plans.card.from_plan.done', $this->done);
    }

    /**
     * The separate count of tasks in testing.
     */
    #[Computed]
    public string $testingLine {
        get => __('plans.progress_line.testing', ['count' => $this->testing]);
    }

    public function __construct(
        public readonly int $done,
        public readonly int $testing,
        public readonly int $total,
    ) {}

    /**
     * Counts the tasks that are still in the plan or phase.
     *
     * @param  array<array-key, TaskContract>  $tasks
     * @return self
     */
    public static function ofTasks(array $tasks): self
    {
        $done = count(array_filter($tasks, static fn (TaskContract $task): bool => $task->hasEnded()));

        $testing = array_filter(
            $tasks,
            static fn (TaskContract $task): bool => $task->status->is(TaskStatus::Testing),
        );

        return new self($done, count($testing), count($tasks));
    }
}
