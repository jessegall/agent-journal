<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages\Plans\Resolvers;

use App\Http\Pages\PageDataResolver;
use Domain\Plans\Data\PlanTasksTabData;
use Domain\Plans\Http\Requests\PlanRequest;
use Domain\Plans\Http\Support\PlanOutline;
use Domain\Plans\Http\Support\PlanReviewView;
use Domain\Plans\Models\Plan;
use Domain\Plans\Repositories\PlanRepository as PlanCardResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * The plan's Tasks tab: its brief, the page of its outline the address asks for, and its review.
 *
 * @extends PageDataResolver<PlanTasksTabData>
 */
#[Scoped]
final class PlanTasksTabResolver extends PageDataResolver
{
    public function __construct(
        private readonly PlanRequest $request,
        private readonly PlanCardResolver $cards,
        private readonly PlanOutline $outline,
        private readonly PlanReviewView $review,
    ) {}

    protected function resolveValue(): PlanTasksTabData
    {
        $plan = Plan::query()->findOrFail($this->request->targetId());
        $card = $this->cards->cardOf($plan);
        $outlinePage = $this->request->outlinePageRequest();
        $outline = $this->outline->of($plan->id, $card->currentPhase, $outlinePage);
        $review = $this->review->of($plan->id);

        return PlanTasksTabData::forPlan($card, $plan->brief, $outline, $review);
    }
}
