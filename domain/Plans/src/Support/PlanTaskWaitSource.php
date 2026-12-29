<?php

declare(strict_types=1);

namespace Domain\Plans\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Plans\Models\Plan;
use Domain\Tasks\Contracts\TaskWaitSource;
use Domain\Tasks\Dto\TaskWaitTarget;
use App\Http\Data\CreationOptionData;
use Override;

/**
 * Lets a task wait for a plan to end.
 */
final readonly class PlanTaskWaitSource implements TaskWaitSource
{
    private const int CHOICES_LIMIT = 50;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function type(): string
    {
        return 'plan';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function find(Actor $actor, string $subjectId): Option
    {
        return Plan::findById($subjectId)->map(self::targetOf(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function choices(Actor $actor): array
    {
        $options = [];

        foreach (Plan::query()->whereNotIn('status', ['completed', 'cancelled'])->latest()->limit(self::CHOICES_LIMIT)->get() as $record) {
            $options[] = CreationOptionData::from([
                'value' => "plan:{$record->id}",
                'label' => "{$record->number} {$record->title}",
            ]);
        }

        return $options;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function targets(array $subjectIds): array
    {
        return Plan::query()->whereKey($subjectIds)->get()->keyBy('id')->map(self::targetOf(...))->all();
    }

    /**
     * The plan as what is waited for.
     */
    private static function targetOf(Plan $plan): TaskWaitTarget
    {
        return new TaskWaitTarget(
            $plan->id,
            __('plans.task_wait.line', ['number' => $plan->number]),
            __('plans.task_wait.over', ['number' => $plan->number]),
            $plan->status->isEnded(),
            new Some($plan->address()),
        );
    }
}
