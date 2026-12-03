<?php

declare(strict_types=1);

namespace Domain\Plans\Http\View;

use App\Http\Navigation\Contracts\DraftProducers;
use App\Projects\Contracts\ProjectRowLabel;
use Domain\Plans\Contracts\PlanRepository;
use Domain\Plans\Data\PhaseReaderData;
use Domain\Plans\Data\PlanCardData;
use Domain\Plans\Data\PlanFiltersData;
use Domain\Plans\Data\PlanReaderData;
use Domain\Plans\Dtos\PlanCard;
use Domain\Plans\Enums\PlanType;
use Domain\Plans\Http\Requests\PhaseRequest;
use Domain\Plans\Http\Requests\PlanRequest;
use Domain\Plans\Http\Requests\PlansRequest;
use Domain\Plans\Http\Requests\PlanTaskRequest;
use Domain\Plans\Models\Plan;
use Domain\Plans\Repositories\PlanRepository as PlanCardResolver;
use Domain\Plans\Support\Plan\PlanGraphEditor;
use Domain\Plans\Support\PlanOutline;
use Domain\Plans\Support\PlanReviewView;
use Domain\Tasks\Contracts\TaskGraphQuery;
use Domain\Tasks\Data\TaskGraph;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The Plans page: the filters it was asked with, the page of plans they find, what a new plan may be, and the plan, phase
 * or plan's task open beside them when one is.
 */
#[TypeScript]
final class PlansPage extends Data
{
    public readonly PlanFiltersData $filters;

    public readonly Lazy|PlanListView $plans;

    /**
     * Whether an agent can plan new work after asking a few questions.
     */
    public readonly bool $canDraft;

    /**
     * @var list<PlanType>
     */
    public readonly array $types;

    public readonly Lazy|PlanReaderView|null $reader;

    public readonly Lazy|PhaseReaderData|null $phase;

    public readonly Lazy|PlanTaskView|null $planTask;

    public function __construct(
        // ----------[ Dependencies ]----------

        #[Hidden, FromContainer(PlanRepository::class)]
        public readonly PlanRepository $resolver,
        #[Hidden, FromContainer(ProjectRowLabel::class)]
        public readonly ProjectRowLabel $projectLabels,
        #[Hidden, FromContainer(DraftProducers::class)]
        public readonly DraftProducers $producers,
        #[Hidden, FromContainer(PlansRequest::class)]
        public readonly PlansRequest $request,
        #[Hidden, FromContainer(PlanRequest::class)]
        public readonly PlanRequest $planRequest,
        #[Hidden, FromContainer(PlanCardResolver::class)]
        public readonly PlanCardResolver $cards,
        #[Hidden, FromContainer(PlanOutline::class)]
        public readonly PlanOutline $outline,
        #[Hidden, FromContainer(PlanReviewView::class)]
        public readonly PlanReviewView $review,
        #[Hidden, FromContainer(TaskGraphQuery::class)]
        public readonly TaskGraphQuery $graphs,
        #[Hidden, FromContainer(PlanGraphEditor::class)]
        public readonly PlanGraphEditor $editing,
        #[Hidden, FromContainer(PhaseReaderRead::class)]
        public readonly PhaseReaderRead $phaseRead,
        #[Hidden, FromContainer(PlanTaskRead::class)]
        public readonly PlanTaskRead $planTaskRead,
        #[Ulid]
        #[Hidden]
        public readonly string|null $planId = null,
        #[Hidden]
        public readonly PhaseRequest|null $phaseRequest = null,
        #[Hidden]
        public readonly PlanTaskRequest|null $planTaskRequest = null,
    ) {
        $this->filters = $this->request->filters();
        $this->canDraft = $this->producers->offersGuided('plan');
        $this->types = PlanType::cases();
        $this->plans = Lazy::closure(fn () => $this->resolvePlans());
        $this->reader = Lazy::closure(fn () => $this->resolveReader());
        $this->phase = Lazy::closure(fn () => $this->resolvePhase());
        $this->planTask = Lazy::closure(fn () => $this->resolvePlanTask());
    }

    // ----------[ Resolvers ]----------

    private function resolvePlans(): PlanListView
    {
        $page = $this->resolver->list($this->filters->toDomain());

        $rows = array_map(fn (PlanCard $card) => PlanRow::from([
            'card' => PlanCardData::fromPlanCard($card),
            'project' => $this->projectLabels->labelFor($card->owner),
        ]), $page->cards);

        return PlanListView::from([
            'rows' => $rows,
            'total' => $page->total,
            'page' => $page->page,
            'lastPage' => max(1, $page->lastPage),
        ]);
    }

    private function resolveReader(): PlanReaderView|null
    {
        if ($this->planId === null) {
            return null;
        }

        $plan = Plan::query()->findOr($this->planId, fn () => throw new NotFoundHttpException());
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
        $address = route('plans.plan', ['plan' => $number, 'tab' => 'graph'], false);
        $graph = $this->graphs->graphOf($plan->id, $plan->taskIds(), $this->planRequest->selectedNode(), $address);

        return $this->editing->offered($graph, $number);
    }

    private function outline(string $tab, Plan $plan, PlanCard $card): PlanReaderData|null
    {
        if ($tab !== 'tasks') {
            return null;
        }

        return $this->readerData($plan, $card);
    }

    private function graph(string $tab, Plan $plan, string $number): TaskGraph|null
    {
        if ($tab !== 'graph') {
            return null;
        }

        return $this->offeredGraph($plan, $number);
    }

    private function resolvePhase(): PhaseReaderData|null
    {
        if ($this->phaseRequest === null) {
            return null;
        }

        return $this->phaseRead->read($this->phaseRequest);
    }

    private function resolvePlanTask(): PlanTaskView|null
    {
        if ($this->planTaskRequest === null) {
            return null;
        }

        return $this->planTaskRead->read($this->planTaskRequest);
    }
}
