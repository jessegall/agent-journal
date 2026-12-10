<?php

declare(strict_types=1);

namespace Domain\Plans\Support;

use App\Actors\Contracts\CurrentActor;
use App\Assignments\Contracts\AssigneeSource;
use App\Assignments\Contracts\AssignmentSource;
use App\Assignments\Contracts\AssignmentTransaction;
use App\Shell\Enums\ReadView;
use App\States\Contracts\Work\CurrentState;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Data\RecordIdentity;
use App\Support\NumberedPage;
use App\Support\Resolver\RecordPage;
use Domain\Plans\Contracts\PlanSource as PlanSourceContract;
use Domain\Plans\Dtos\AssignedPlanList;
use Domain\Plans\Dtos\AssignedPlanSelection;
use Domain\Plans\Dtos\PhaseDetail;
use Domain\Plans\Dtos\PlanCard;
use Domain\Plans\Dtos\PlanDetail;
use Domain\Plans\Dtos\PlanList;
use Domain\Plans\Dtos\PlanListSelection;
use Domain\Plans\Dtos\PlanSelection;
use Domain\Plans\Dtos\Support\PlanListQuery;
use Domain\Plans\Exceptions\PlanMissing;
use Domain\Plans\Http\Resolvers\PlanListPageResolver;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PlanResolver;
use Domain\Plans\Support\States\WorkOnPlansState;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\None;
use PhpOption\Option;

/**
 * The named reads of plans for whoever acts in this request. Every agent and the user read every plan. Progress comes
 * from the task tallies Plans keeps on its plan and phase rows, never from reading the tasks; agent names come from
 * Core's labels.
 *
 * @deprecated
 */
#[Scoped]
final readonly class PlanSource implements PlanSourceContract
{
    public function __construct(

        private CurrentActor $actors,
        private AssignmentSource $assignments,
        private AssigneeSource $assignees,
        private AssignmentTransaction $transaction,
        private CurrentState $states,

    ) {}

    public function list(PlanListSelection $filters): PlanList
    {
        $focused = $this->focusedPlanId();
        $list = PlanListQuery::of($filters->search, $filters->states, $focused);
        $size = min(max(1, $filters->perPage), NumberedPage::LARGEST_SIZE);
        $listed = $this->listedPage($list, $filters->page, $size);
        $cards = $this->cardsOf($listed->getCollection(), $focused);
        $selection = $this->selection($filters, $focused);

        return new PlanList(
            $cards,
            $filters,
            $listed->currentPage(),
            $size,
            $listed->lastPage(),
            $listed->total(),
            $selection,
        );
    }

    /**
     * @return Builder<Plan>
     */
    public function query(): Builder
    {
        return Plan::query()->listOrder($this->focusedPlanId());
    }

    public function assignedToCaller(AssignedPlanSelection $filters): AssignedPlanList
    {
        $holder = AssigneeIdentity::of($this->actors->actor());
        $focused = $this->focusedPlanId();

        return $this->transaction->run(fn (): AssignedPlanList => $this->heldPlans($filters, $holder, $focused));
    }

    /**
     * One plan's card, with the same progress and current phase every list of plans shows.
     */
    public function cardOf(Plan $plan): PlanCard
    {
        return $this->cardsOf($plan->newCollection([$plan]), $this->focusedPlanId())[0];
    }

    /**
     * The cards of these plans, with the same progress and current phase every list of plans shows.
     *
     * @param  Collection<int, Plan>  $plans
     * @return list<PlanCard>
     */
    public function cardsOfPlans(Collection $plans): array
    {
        return $this->cardsOf($plans, $this->focusedPlanId());
    }

    public function plan(string $planId, ReadView $view, int $taskOffset = 0): PlanDetail
    {
        $this->actors->actor();
        $missing = PlanMissing::withId($planId);
        $found = PlanResolver::option($planId)->resolve();
        $plan = $found->getOrThrow($missing);
        $card = $this->cardOf($plan);
        [$phases, $nextTaskOffset] = $this->phaseWindow($plan, $taskOffset);

        return $plan->details($card, $phases, $nextTaskOffset, $view->includesText());
    }

    /**
     * The plan the caller's own stack works on now, read once from its highest live plan frame; none for an actor that
     * works on no stack, and never another target's plan.
     *
     * @return Option<string>
     */
    private function focusedPlanId(): Option
    {
        return $this->states->recordOfCaller(WorkOnPlansState::class)->map(fn (RecordIdentity $plan) => $plan->id);
    }

    /**
     * @param  Option<string>  $focused
     */
    private function selection(PlanListSelection $filters, Option $focused): PlanSelection
    {
        if ($this->hasNoSelectedPlan($filters)) {
            return PlanSelection::none();
        }

        $selected = $this->selectedPlan($filters);

        if ($selected->isEmpty()) {
            return PlanSelection::missing();
        }

        $plan = $selected->get();

        $isInsideFilter = $this->isListed($plan, $filters->search);

        $card = $this->cardsOf($plan->newCollection([$plan]), $focused)[0];

        return PlanSelection::found(
            $card,
            $isInsideFilter,
            $plan->brief,
        );
    }

    /**
     * Builds the cards with a fixed number of queries, none of them over tasks or over every phase: each plan's
     * current phase from the phase tallies in one grouped query, and the plans' assignments with their holders' names
     * through Core.
     *
     * @param  Collection<int, Plan>  $plans
     * @param  Option<string>  $focused
     * @return list<PlanCard>
     */
    private function cardsOf(Collection $plans, Option $focused): array
    {
        $holders = $this->assignees->holdersOfRecords(
            array_values($plans->map(fn (Plan $plan) => $plan->assignmentIdentity())->all()),
        );

        $withPhases = EloquentCollection::make($plans->all())->load('phases');

        $cards = $withPhases->map(function (Plan $plan) use ($holders, $focused): PlanCard {
            $holder = $holders->forRecord($plan->assignmentIdentity());

            return $plan->card($plan->currentPhaseNumber(), $holder, $focused->getOrElse(null) === $plan->id);
        });

        return array_values($cards->all());
    }

    /**
     * The plan's phases with the task references from the offset, at most 50 in all, and the offset after them while
     * more remain.
     *
     * @return array{0: list<PhaseDetail>, 1: int|null}
     */
    private function phaseWindow(Plan $plan, int $taskOffset): array
    {
        $phases = [];
        $position = 0;
        $end = $taskOffset + self::TASKS_PER_READ;

        $planPhases = $plan->phases;

        $withTasks = $planPhases->load('phaseTasks');
        $taskIdsByPhase = $withTasks->mapWithKeys(static fn (Phase $phase) => [$phase->id => $phase->taskIds()])->all();

        foreach ($planPhases as $phase) {
            $taskIds = $taskIdsByPhase[$phase->id];
            $sliceStart = max($position, $taskOffset);
            $phases[] = $phase->details(array_slice($taskIds, $sliceStart - $position, max(0, $end - $sliceStart)));
            $position += count($taskIds);
        }

        return [
            $phases,
            $position > $end ? $end : null,
        ];
    }

    /**
     * @return Option<Plan>
     */
    private function selectedPlan(PlanListSelection $filters): Option
    {
        return PlanResolver::option((string) $filters->selectedPlanId)->resolve();
    }

    /**
     * The page of the list, the last page when the number asked for lies past it.
     *
     * @return LengthAwarePaginator<int, Plan>
     */
    private function listedPage(PlanListQuery $list, int $number, int $size): LengthAwarePaginator
    {
        $requestedPage = new RecordPage(max(1, $number), $size);
        $listed = PlanListPageResolver::of($list, $requestedPage)->resolve();

        if (self::isWithinLastPage($listed)) {
            return $listed;
        }

        $last = new RecordPage($listed->lastPage(), $size);

        return PlanListPageResolver::of($list, $last)->resolve();
    }

    /**
     * Whether the page lies at or before the list's last page.
     *
     * @param  LengthAwarePaginator<int, Plan>  $page
     */
    private static function isWithinLastPage(LengthAwarePaginator $page): bool
    {
        return $page->currentPage() <= $page->lastPage();
    }

    /**
     * Whether the plan is among those the search lists.
     */
    private function isListed(Plan $plan, string|null $search = null): bool
    {
        $none = None::create();
        $list = PlanListQuery::of($search, [], $none);
        $first = new RecordPage(1, 1);
        $listed = PlanListPageResolver::of($list->among([$plan->id]), $first)->resolve();

        return $listed->total() > 0;
    }

    /**
     * @param  Option<string>  $focused
     */
    private function heldPlans(
        AssignedPlanSelection $filters,
        AssigneeIdentity $holder,
        Option $focused,
    ): AssignedPlanList {
        $heldIds = $this->assignments->allRecordIdsFor(Plan::linkType(), $holder);
        $list = PlanListQuery::of($filters->search, $filters->states, $focused);
        $page = new RecordPage($filters->page->number, $filters->page->size);
        $held = PlanListPageResolver::of($list->among($heldIds), $page)->resolve();
        $cards = $this->cardsOf($held->getCollection(), $focused);

        return new AssignedPlanList($cards, $filters->page, $held->total());
    }

    private function hasNoSelectedPlan(PlanListSelection $filters): bool
    {
        return $filters->selectedPlanId === null;
    }
}
