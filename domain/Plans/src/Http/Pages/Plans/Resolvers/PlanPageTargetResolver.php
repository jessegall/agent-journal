<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages\Plans\Resolvers;

use App\Http\Pages\ChildPages\Data\ChildPageTabData;
use App\Http\Pages\Resolver;
use Domain\Plans\Data\PlanCardData;
use Domain\Plans\Http\Layouts\Plans\PlanShowPageLayout;
use Domain\Plans\Http\Pages\Plans\Data\PlanPageTargetData;
use Domain\Plans\Http\Requests\PlanRequest;
use Domain\Plans\Models\Plan;
use Domain\Plans\Repositories\PlanRepository as PlanCardResolver;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The plan the page's address names, with its tabs; a plan that is gone is not found.
 *
 * @extends Resolver<PlanPageTargetData>
 */
final class PlanPageTargetResolver extends Resolver
{
    public function __construct(
        private readonly PlanRequest $request,
        private readonly PlanCardResolver $cards,
    ) {}

    public function resolve(): PlanPageTargetData
    {
        $planId = $this->request->targetId();
        $plan = Plan::query()->findOr($planId, fn () => throw new NotFoundHttpException());
        $card = $this->cards->cardOf($plan);
        $routeValues = ['plan' => $this->request->route('plan')];
        $tabs = ChildPageTabData::tabsOf(PlanShowPageLayout::childPages(), $routeValues, $planId);
        $cardData = PlanCardData::fromPlanCard($card);

        return new PlanPageTargetData($cardData, $tabs);
    }
}
