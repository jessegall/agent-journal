<?php

declare(strict_types=1);

namespace Domain\Plans\Http\View;

use App\Http\Navigation\Contracts\DraftProducers;
use App\Http\Navigation\Enums\Icon;
use App\Http\Pages\ListPage\Data\CreationFieldData;
use App\Http\Pages\ListPage\Data\CreationFormData;
use App\Http\Pages\ListPage\Data\CreationOptionData;
use App\Http\Pages\ListPage\Data\ListPageRowData;
use App\Http\Pages\ListPage\Data\PageActionData;
use App\Http\Pages\ListPage\Data\PageActionSetData;
use App\Http\Pages\ListPage\Data\PageNoticeData;
use App\Http\Pages\ListPage\ListPage;
use App\Http\Pages\ListPage\Search\TitleSearch;
use App\Projects\Contracts\ProjectRowLabel;
use Domain\Plans\Contracts\PlanRepository;
use Domain\Plans\Data\PhaseReaderData;
use Domain\Plans\Data\PlanCardData;
use Domain\Plans\Data\PlanReaderData;
use Domain\Plans\Dtos\PlanCard;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Enums\PlanType;
use Domain\Plans\Http\Requests\PhaseRequest;
use Domain\Plans\Http\Requests\PlanRequest;
use Domain\Plans\Http\Requests\PlanTaskRequest;
use Domain\Plans\Models\Plan;
use Domain\Plans\Repositories\PlanRepository as PlanCardResolver;
use Domain\Plans\Support\Plan\PlanGraphEditor;
use Domain\Plans\Support\PlanOutline;
use Domain\Plans\Support\PlanReviewView;
use Domain\Tasks\Contracts\TaskGraphQuery;
use Domain\Tasks\Data\TaskGraph;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Lazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The Plans page: every plan, searched and paged, what a new plan may be, and the plan, phase or plan's task open beside
 * the list when one is.
 *
 * @extends ListPage<Plan>
 */
#[TypeScript]
final class PlansPage extends ListPage
{
    private const string NEW_PLAN = 'plan';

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
        #[Hidden, FromContainer(Request::class)]
        public readonly Request $request,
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
        $this->reader = Lazy::closure(fn () => $this->resolveReader());
        $this->phase = Lazy::closure(fn () => $this->resolvePhase());
        $this->planTask = Lazy::closure(fn () => $this->resolvePlanTask());
    }

    // ----------[ Resolvers ]----------

    protected function title(): string
    {
        return 'Plans';
    }

    protected function query(): Builder
    {
        return $this->cards->query();
    }

    protected function rowsOf(Collection $items): array
    {
        $plans = new EloquentCollection($items->all());

        return array_map($this->rowOf(...), $this->cards->cardsOfPlans($plans));
    }

    protected function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(
            Icon::Plan,
            'No plans yet',
            'A plan breaks bigger work into phases and tasks that agents can pick up.',
        );
    }

    protected function startNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::Plan, 'Plans', 'A plan breaks bigger work into phases and tasks. Choose one to read it.');
    }

    protected function actions(): PageActionSetData
    {
        $newPlan = PageActionData::dialog('New plan', self::NEW_PLAN);
        $ways = [
            PageActionData::dialog('Write it yourself', self::NEW_PLAN),
            PageActionData::draft('Plan it with an agent', self::NEW_PLAN),
        ];

        $offered = $this->canDraft() ? $ways : [];

        return PageActionSetData::led($newPlan->withOptions($offered, 'More ways to make a plan'));
    }

    protected function creationForms(): array
    {
        $types = array_map(fn (PlanType $type) => CreationOptionData::named($type->value), PlanType::cases());
        $fields = [
            CreationFieldData::line('title', 'Title'),
            CreationFieldData::line('brief', 'Goal'),
            CreationFieldData::choice('type', 'Type', $types),
        ];
        $url = route('plans.create-plan', absolute: false);
        $noun = $this->canDraft() ? 'plan' : null;

        $form = CreationFormData::forRecord(self::NEW_PLAN, 'New plan', $url, $fields, 'Create plan', 'Plan created');

        return [$form->draftedAs($noun, 'Plan it with an agent')];
    }

    protected function selectedKey(): string|null
    {
        $plan = $this->request->route('plan');

        return is_string($plan) ? $plan : null;
    }

    protected function searchLabel(): string
    {
        return 'Search plans';
    }

    protected function searchProvider(): string
    {
        return TitleSearch::class;
    }

    /**
     * Whether an agent can plan new work after asking a few questions.
     */
    private function canDraft(): bool
    {
        return $this->producers->offersGuided('plan');
    }

    private function rowOf(PlanCard $card): ListPageRowData
    {
        $project = $this->projectLabels->labelFor($card->owner) ?? 'Global';
        $address = route('plans.plan', ['plan' => $card->number], false);
        $href = $this->keepingListQuery($address);

        $line = "{$project} · {$this->progressOf($card)}";

        return new ListPageRowData(
            key: (string) $card->number,
            label: "Plan {$card->number} · {$card->title}",
            line: $line,
            href: $href,
            icon: Icon::Plan,
        );
    }

    /**
     * Where a plan stands, in words: cancelled, no tasks yet, or how many of its tasks are done.
     */
    private function progressOf(PlanCard $card): string
    {
        return match (true) {
            $card->status === PlanStatus::Cancelled => 'Cancelled',
            $card->progress->total === 0 => 'No tasks',
            default => "{$card->progress->finished} of {$card->progress->total} tasks done",
        };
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
