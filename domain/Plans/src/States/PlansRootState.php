<?php

declare(strict_types=1);

namespace Domain\Plans\States;

use App\Engine\Records\RecordReference;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\State;
use App\Engine\States\WakeLine;
use Domain\Core\Agents\AgentActorType;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Events\PlanStatusReported;
use Domain\Plans\Models\Plan;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskUpdated;
use Generator;

/**
 * Keeps which plan the agent has in focus, and notifies it when another actor approves or starts its plan.
 */
#[State(AgentActorType::class, 'plans.root', isRoot: true)]
final class PlansRootState extends ActorState
{
    /**
     * How many plans it keeps the order of.
     */
    private const int PLANS_LIMIT = 20;

    /**
     * The plans the agent works on, whoever made them: first those it started a task of, the last one first, and behind
     * them its own that were started.
     *
     * @var list<string>
     */
    public array $workedPlanIds = [];

    // ----------[ Events ]----------

    /**
     * Puts the plan of a task the agent works on in focus. A task outside every plan leaves the focus where it is.
     *
     * @param  TaskUpdated  $event
     * @return list<never>
     */
    #[ForActor('holderId')]
    public function onTaskUpdated(TaskUpdated $event): array
    {
        if ($event->status->isNot(TaskStatus::Started) || $event->holderId->select($this->actorId)->isEmpty()) {
            return [];
        }

        foreach (Plan::query()->holdingTask($event->taskId)->underway()->option() as $plan) {
            $this->keepInOrder([$plan->id, ...$this->workedPlanIds]);
        }

        return [];
    }

    /**
     * Keeps a plan of the agent that was started, and delivers a notice if the reported status is still current.
     *
     * @param  PlanStatusReported  $event
     * @return Generator<mixed, WakeLine>
     */
    #[ForActor('ownerId')]
    public function onPlanStatusReported(PlanStatusReported $event): Generator
    {
        if ($event->ownerId !== $this->actorId) {
            return;
        }

        if ($event->status->is(PlanStatus::Started)) {
            $this->keepInOrder([...$this->workedPlanIds, $event->planId]);
        }

        if ($event->causerId->select($this->actorId)->isDefined()) {
            return;
        }

        $plans = Plan::query()->whereKey($event->planId)->withStatuses($event->status)->option();
        $prompt = $event->status->is(PlanStatus::Approved) ? 'plans.prompts.approved' : 'plans.prompts.started';

        foreach ($plans as $plan) {
            $line = __($prompt, ['number' => $plan->number]);

            yield WakeLine::about(RecordReference::to(Plan::class, $plan->id), $line);
        }
    }

    // ----------[ Internals ]----------

    /**
     * Keeps the plans in this order, each once.
     *
     * @param  list<string>  $planIds
     * @return void
     */
    private function keepInOrder(array $planIds): void
    {
        $this->workedPlanIds = array_slice(array_values(array_unique($planIds)), 0, self::PLANS_LIMIT);
    }
}
