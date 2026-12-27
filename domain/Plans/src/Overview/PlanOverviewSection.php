<?php

declare(strict_types=1);

namespace Domain\Plans\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Overview\Contracts\OverviewSection;
use App\Engine\Overview\ShortList;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Models\Plan;
use Domain\Plans\Support\WorkedPlanReader;
use Override;

/**
 * The plans in an agent's overview that have not ended, beside the one it works on.
 */
final readonly class PlanOverviewSection implements OverviewSection
{
    /**
     * The statuses of a plan that has not ended.
     */
    private const array OPEN_STATUSES = [
        PlanStatus::Started,
        PlanStatus::Approved,
        PlanStatus::AwaitingApproval,
        PlanStatus::Draft,
    ];

    public function __construct(private WorkedPlanReader $plans) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function heading(): string
    {
        return __('plans.overview.heading');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function priority(): int
    {
        return 450;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function linesFor(Actor $actor): array
    {
        $workedIds = $this->plans->planOf($actor)->map(static fn (Plan $plan): array => [$plan->id])->getOrElse([]);
        $open = Plan::query()->forActor($actor)->withStatuses(...self::OPEN_STATUSES)
            ->whereKeyNot($workedIds)
            ->oldest('number');

        return ShortList::ofQuery($open, self::lineOf(...), 'plans.overview.left_out');
    }

    /**
     * The line that shows the plan.
     */
    private static function lineOf(Plan $plan): string
    {
        return __('plans.overview.plan', [
            'id' => $plan->id,
            'number' => $plan->number,
            'status' => $plan->status->label(),
            'title' => $plan->title,
        ]);
    }
}
