<?php

declare(strict_types=1);

namespace Domain\Plans\Repositories;

use App\Actors\Contracts\CurrentActor;
use App\Assignments\Contracts\AssigneeRepository;
use App\Assignments\Contracts\AssignmentRepository;
use App\Assignments\Contracts\AssignmentTransaction;
use App\Shell\Enums\ReadView;
use App\States\Contracts\Work\CurrentState;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Data\RecordIdentity;
use App\Support\NumberedPage;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Plans\Contracts\PlanRepository as PlanResolverContract;
use Domain\Plans\Dtos\AssignedPlanFilters;
use Domain\Plans\Dtos\AssignedPlanList;
use Domain\Plans\Dtos\PhaseDetails;
use Domain\Plans\Dtos\PlanCard;
use Domain\Plans\Dtos\PlanDetails;
use Domain\Plans\Dtos\PlanFilters;
use Domain\Plans\Dtos\PlanList;
use Domain\Plans\Dtos\PlanSelection;
use Domain\Plans\Exceptions\PhaseMissing;
use Domain\Plans\Exceptions\PlanMissing;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PhaseResolver;
use Domain\Plans\Resolvers\PhaseTaskResolver;
use Domain\Plans\Support\States\WorkOnPlansState;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use PhpOption\Option;

/**
 * The named reads of plans for whoever acts in this request. Every agent and the user read every plan. Progress comes
 * from the task tallies Plans keeps on its plan and phase rows, never from reading the tasks; agent names come from
 * Core's labels.
 */
#[Scoped]
final readonly class PlanRepository implements PlanResolverContract
{
    public function __construct(
        private CurrentActor $actors,
        private AssignmentRepository $assignments,
        private AssigneeRepository $assignees,
        private AssignmentTransaction $transaction,
        private CurrentState $states,
        #[Resolver]
        private PhaseResolver $phaseResolver,
        #[Resolver]
        private PhaseTaskResolver $phaseTaskResolver,
    ) {}

    public function list(PlanFilters $filters): PlanList
    {
        $focused = $this->focusedPlanId();
        $total = $this->listed($filters)->count();
        $size = min(max(1, $filters->perPage), NumberedPage::LARGEST_SIZE);
        $lastPage = max(1, (int) ceil($total / $size));
        $page = min(max(1, $filters->page), $lastPage);
        $cards = $this->listedCards($filters, $focused, $page, $size);
        $selection = $this->selection($filters, $focused);

        return new PlanList(
            $cards,
            $filters,
            $page,
            $size,
            $lastPage,
            $total,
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

    public function assignedToCaller(AssignedPlanFilters $filters): AssignedPlanList
    {
        $holder = AssigneeIdentity::of($this->actors->actor());
        $focused = $this->focusedPlanId();

        return $this->transaction->run(function () use ($filters, $holder, $focused): AssignedPlanList {
            $heldIds = $this->assignments->allRecordIdsFor(Plan::linkType(), $holder);
            $matching = Plan::query()->amongIds($heldIds)->matching($filters->search)->inStates($filters->states);
            $total = $matching->clone()->count();
            $plans = $matching->listOrder($focused)->forPage($filters->page->number, $filters->page->size)->get();

            return new AssignedPlanList($this->cardsOf($plans, $focused), $filters->page, $total);
        });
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
     * @param  EloquentCollection<int, Plan>  $plans
     * @return list<PlanCard>
     */
    public function cardsOfPlans(EloquentCollection $plans): array
    {
        return $this->cardsOf($plans, $this->focusedPlanId());
    }

    public function plan(string $planId, ReadView $view, int $taskOffset = 0): PlanDetails
    {
        $this->actors->actor();
        $plan = Plan::query()->findOr($planId, PlanMissing::throwing()->withId($planId));
        $card = $this->cardOf($plan);
        [$phases, $nextTaskOffset] = $this->phaseWindow($plan, $taskOffset);

        return $plan->details($card, $phases, $nextTaskOffset, $view->includesText());
    }

    public function phase(string $phaseId): PhaseDetails
    {
        $this->actors->actor();
        $phase = Phase::query()->findOr($phaseId, PhaseMissing::throwing()->withId($phaseId));

        return $phase->details();
    }

    /**
     * The plans a list counts and shows: by its search, and by its states when it names any.
     *
     * @return Builder<Plan>
     */
    private function listed(PlanFilters $filters): Builder
    {
        return Plan::query()->matching($filters->search)->when(
            $filters->states !== [],
            fn (Builder $query) => $query->inStates($filters->states),
        );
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
    private function selection(PlanFilters $filters, Option $focused): PlanSelection
    {
        if ($filters->selectedPlanId === null && $filters->selectedPlanNumber === null) {
            return PlanSelection::none();
        }

        $plan = $this->selectedPlan($filters);

        if ($plan === null) {
            return PlanSelection::missing();
        }

        $isInsideFilter = Plan::query()->matching($filters->search)->whereKey($plan->id)->exists();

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
     * @param  EloquentCollection<int, Plan>  $plans
     * @param  Option<string>  $focused
     * @return list<PlanCard>
     */
    private function cardsOf(EloquentCollection $plans, Option $focused): array
    {
        $currentPhaseOf = $this->phaseResolver->currentNumbersOf(array_values(array_map(strval(...), $plans->modelKeys())))->resolve();

        $holders = $this->assignees->holdersOfRecords(
            array_values($plans->map(fn (Plan $plan) => $plan->assignmentIdentity())->all()),
        );

        $cards = $plans->map(function (Plan $plan) use ($currentPhaseOf, $holders, $focused): PlanCard {
            $holder = $holders->forRecord($plan->assignmentIdentity());

            return $plan->card($currentPhaseOf[$plan->id] ?? null, $holder, $focused->getOrElse(null) === $plan->id);
        });

        return array_values($cards->all());
    }

    /**
     * The plan's phases with the task references from the offset, at most 50 in all, and the offset after them while
     * more remain.
     *
     * @return array{0: list<PhaseDetails>, 1: int|null}
     */
    private function phaseWindow(Plan $plan, int $taskOffset): array
    {
        $phases = [];
        $position = 0;
        $end = $taskOffset + self::TASKS_PER_READ;

        $planPhases = $plan->phases()->get();

        $taskIdsByPhase = $this->phaseTaskResolver->taskIdsByPhase(
            array_values(array_map(strval(...), $planPhases->modelKeys())),
        )->resolve();

        foreach ($planPhases as $phase) {
            $taskIds = $taskIdsByPhase[$phase->id];
            $sliceStart = max($position, $taskOffset);
            $phases[] = $phase->withTasks(array_slice($taskIds, $sliceStart - $position, max(0, $end - $sliceStart)));
            $position += count($taskIds);
        }

        return [
            $phases,
            $position > $end ? $end : null,
        ];
    }

    private function selectedPlan(PlanFilters $filters): Plan|null
    {
        if ($filters->selectedPlanId !== null) {
            return Plan::query()->find($filters->selectedPlanId);
        }

        return Plan::query()->withNumber($filters->selectedPlanNumber)->first();
    }

    /**
     * @param  Option<string>  $focused
     * @return list<PlanCard>
     */
    private function listedCards(PlanFilters $filters, Option $focused, int $page, int $size): array
    {
        $plans = $this->listed($filters)->listOrder($focused)->forPage($page, $size)->get();

        return $this->cardsOf($plans, $focused);
    }
}
