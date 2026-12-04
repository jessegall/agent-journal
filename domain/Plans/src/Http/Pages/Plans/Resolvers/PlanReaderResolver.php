<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages\Plans\Resolvers;

use App\Http\Pages\Resolver;
use Domain\Plans\Data\PlanCardData;
use Domain\Plans\Data\PlanReaderData;
use Domain\Plans\Dtos\PlanCard;
use Domain\Plans\Http\Requests\PlanRequest;
use Domain\Plans\Http\View\PlanReaderView;
use Domain\Plans\Models\Plan;
use Domain\Plans\Repositories\PlanRepository as PlanCardResolver;
use Domain\Plans\Support\Plan\PlanGraphEditor;
use Domain\Plans\Support\PlanOutline;
use Domain\Plans\Support\PlanReviewView;
use Domain\Tasks\Contracts\TaskGraphQuery;
use Domain\Tasks\Data\TaskGraph;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Optional;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @extends Resolver<Lazy|Optional>
 */
final class PlanReaderResolver extends Resolver
{
    public function __construct(
        private readonly PlanRequest $planRequest,
        private readonly PlanCardResolver $cards,
        private readonly PlanOutline $outline,
        private readonly PlanReviewView $review,
        private readonly TaskGraphQuery $graphs,
        private readonly PlanGraphEditor $editing,
    ) {}

    public function resolve(): Lazy|Optional
    {
        if (! $this->planRequest->routeIs('plans.plan', 'plans.plan-graph', 'plans.plan-graph-node')) {
            return Optional::create();
        }

        return Lazy::closure($this->read(...));
    }

    private function read(): PlanReaderView
    {
        $id = $this->planRequest->planId();
        $plan = Plan::query()->findOr($id, fn () => throw new NotFoundHttpException());
        $card = $this->cards->cardOf($plan);
        $tab = $this->planRequest->chosenTab();
        $number = (string) $card->number;

        $planCardData = PlanCardData::fromPlanCard($card);

        $outline = $this->outline($tab, $plan, $card);
        $graph = $this->graph($tab, $plan, $number);

        return new PlanReaderView(
            $planCardData,
            $tab,
            $outline,
            $graph,
        );
    }

    private function readerData(Plan $plan, PlanCard $card): PlanReaderData
    {
        $outline = $this->outline->of($plan->id, $card->currentPhase, $this->planRequest->outlinePageAsk());
        $review = $this->review->of($plan->id);

        return PlanReaderData::forPlan($card, $plan->brief, $outline, $review);
    }

    private function offeredGraph(Plan $plan, string $number): TaskGraph
    {
        $address = route('plans.plan-graph', ['plan' => $number], false);
        $graph = $this->graphs->graphOf($plan->id, $plan->taskIds(), $this->planRequest->selectedNode(), $address);

        return $this->editing->offered($graph, $number);
    }

    private function outline(string $tab, Plan $plan, PlanCard $card): PlanReaderData|Optional
    {
        if ($tab !== 'tasks') {
            return Optional::create();
        }

        return $this->readerData($plan, $card);
    }

    private function graph(string $tab, Plan $plan, string $number): TaskGraph|Optional
    {
        if ($tab !== 'graph') {
            return Optional::create();
        }

        return $this->offeredGraph($plan, $number);
    }
}
