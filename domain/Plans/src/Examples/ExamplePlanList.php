<?php

declare(strict_types=1);

namespace Domain\Plans\Examples;

use App\Engine\Options\Option;
use Domain\Plans\Enums\PlanStatus;
use Domain\Tasks\Enums\TaskStatus;

/**
 * The made-up plans of a bakery with a web shop.
 */
final readonly class ExamplePlanList
{
    /**
     * The plans in the order of their numbers, the newest first.
     *
     * @return list<ExamplePlan>
     */
    public function all(): array
    {
        $open = TaskStatus::Open;
        $done = TaskStatus::Completed;

        return [
            new ExamplePlan('easter', 4, PlanStatus::Draft),
            new ExamplePlan('wedding-cakes', 3, PlanStatus::AwaitingApproval, [
                new ExamplePhase('wedding-cakes', 1, 16, [$open, $open]),
                new ExamplePhase('wedding-cakes', 2, 18, [$open, $open]),
            ]),
            new ExamplePlan('web-shop', 2, PlanStatus::Started, [
                new ExamplePhase('web-shop', 1, 7, [$done, $done, $done, $done]),
                new ExamplePhase('web-shop', 2, 11, [$done, TaskStatus::Started, TaskStatus::Testing]),
                new ExamplePhase('web-shop', 3, 14, [$open, $open]),
            ]),
            new ExamplePlan('mill-street', 1, PlanStatus::Completed, [
                new ExamplePhase('mill-street', 1, 1, [$done, $done, $done]),
                new ExamplePhase('mill-street', 2, 4, [$done, $done, $done]),
            ]),
        ];
    }

    /**
     * The plan with the key; none for a key no plan has.
     *
     * @param  string  $key
     * @return Option<ExamplePlan>
     */
    public function find(string $key): Option
    {
        return Option::fromValue(array_find($this->all(), static fn (ExamplePlan $plan): bool => $plan->key === $key));
    }

    /**
     * The plans in the status.
     *
     * @param  PlanStatus  $status
     * @return list<ExamplePlan>
     */
    public function withStatus(PlanStatus $status): array
    {
        return array_values(array_filter(
            $this->all(),
            static fn (ExamplePlan $plan): bool => $plan->status->is($status),
        ));
    }
}
