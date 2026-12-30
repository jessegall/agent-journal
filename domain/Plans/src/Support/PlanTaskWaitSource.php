<?php

declare(strict_types=1);

namespace Domain\Plans\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\CreationOptionData;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Models\Plan;
use Domain\Tasks\Contracts\TaskWaitSource;
use Domain\Tasks\Dto\TaskUserStep;
use Domain\Tasks\Dto\TaskWaitTarget;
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

        $open = array_filter(PlanStatus::cases(), static fn (PlanStatus $status): bool => ! $status->isEnded());
        $plans = Plan::query()->withStatuses(...$open)->latest()->limit(self::CHOICES_LIMIT)->get();

        foreach ($plans as $record) {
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
     * {@inheritDoc}
     */
    #[Override]
    public function waitingForUser(): Option
    {
        return new Some(Plan::query()->withStatuses(PlanStatus::AwaitingApproval)->select('id'));
    }

    /**
     * The plan as what is waited for.
     */
    private static function targetOf(Plan $plan): TaskWaitTarget
    {
        $step = new TaskUserStep(__('plans.task_wait.approve'), $plan->title);

        return new TaskWaitTarget(
            $plan->id,
            __('plans.task_wait.line', ['number' => $plan->number]),
            __('plans.task_wait.over', ['number' => $plan->number]),
            $plan->status->isEnded(),
            new Some($plan->address()),
            Option::when($plan->status->is(PlanStatus::AwaitingApproval), $step),
        );
    }
}
