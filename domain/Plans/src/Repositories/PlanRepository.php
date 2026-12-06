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
use Domain\Plans\Dtos\AssignedPlanList;
use Domain\Plans\Dtos\AssignedPlanSelection;
use Domain\Plans\Dtos\PhaseDetail;
use Domain\Plans\Dtos\PlanCard;
use Domain\Plans\Dtos\PlanDetail;
use Domain\Plans\Dtos\PlanList;
use Domain\Plans\Dtos\PlanListSelection;
use Domain\Plans\Dtos\PlanSelection;
use Domain\Plans\Exceptions\PhaseMissing;
use Domain\Plans\Exceptions\PlanMissing;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PhaseResolver;
use Domain\Plans\Resolvers\PhaseTaskResolver;
use Domain\Plans\Resolvers\PlanResolver;
use Domain\Plans\Support\States\WorkOnPlansState;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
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
        private PlanResolver $planResolver,
        #[Resolver]
        private PhaseResolver $phaseResolver,
        #[Resolver]
        private PhaseTaskResolver $phaseTaskResolver,
    ) {}

    public function list(PlanListSelection $filters): PlanList
    {
        $focused = $this->focusedPlanId();
        $total = $this->planResolver->countListed($filters->search, $filters->states)->resolve();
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
        $plan = $this->planResolver->ofId($planId)->refusing($missing)->one()->resolve();
        $card = $this->cardOf($plan);
        [$phases, $nextTaskOffset] = $this->phaseWindow($plan, $taskOffset);

        return $plan->details($card, $phases, $nextTaskOffset, $view->includesText());
    }

    public function phase(string $phaseId): PhaseDetail
    {
        $this->actors->actor();
        $missing = PhaseMissing::withId($phaseId);
        $phase = $this->phaseResolver->ofId($phaseId)->refusing($missing)->one()->resolve();

        $taskIds = $this->phaseTaskResolver->taskIdsForPhase($phase->id)->resolve();

        return $phase->details($taskIds);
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
        if ($filters->selectedPlanId === null && $filters->selectedPlanNumber === null) {
            return PlanSelection::none();
        }

        $selected = $this->selectedPlan($filters);

        if ($selected->isEmpty()) {
            return PlanSelection::missing();
        }

        $plan = $selected->get();

        $isInsideFilter = $this->planResolver->isListed($plan->id, $filters->search)->resolve();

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
        $planIds = array_values($plans->map(static fn (Plan $plan) => $plan->id)->all());
        $currentPhaseOf = $this->phaseResolver->currentNumbersFor($planIds)->resolve();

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
     * @return array{0: list<PhaseDetail>, 1: int|null}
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

    /**
     * @return Option<Plan>
     */
    private function selectedPlan(PlanListSelection $filters): Option
    {
        if ($filters->selectedPlanId !== null) {
            return $this->planResolver->optionalById($filters->selectedPlanId)->resolve();
        }

        return $this->planResolver->numbered((int) $filters->selectedPlanNumber)->optional()->resolve();
    }

    /**
     * @param  Option<string>  $focused
     * @return list<PlanCard>
     */
    private function listedCards(PlanListSelection $filters, Option $focused, int $page, int $size): array
    {
        $listed = $this->planResolver->listedPage($filters->search, $filters->states, $focused, $page, $size);
        $plans = $listed->many()->resolve();

        return $this->cardsOf($plans, $focused);
    }

    /**
     * @param  Option<string>  $focused
     */
    private function heldPlans(AssignedPlanSelection $filters, AssigneeIdentity $holder, Option $focused): AssignedPlanList
    {
        $heldIds = $this->assignments->allRecordIdsFor(Plan::linkType(), $holder);
        $total = $this->planResolver->countHeld($heldIds, $filters->search, $filters->states)->resolve();
        $number = $filters->page->number;
        $size = $filters->page->size;
        $search = $filters->search;
        $states = $filters->states;
        $held = $this->planResolver->heldPage($heldIds, $search, $states, $focused, $number, $size);
        $plans = $held->many()->resolve();

        return new AssignedPlanList($this->cardsOf($plans, $focused), $filters->page, $total);
    }
}
