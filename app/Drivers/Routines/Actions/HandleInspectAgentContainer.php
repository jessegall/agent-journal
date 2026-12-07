<?php

declare(strict_types=1);

namespace App\Drivers\Routines\Actions;

use App\Bus\Routines\ActionResult;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Docker\ContainerOwnership;
use App\Docker\Contracts\DockerApi;
use App\Docker\Dtos\ContainerInspection;
use App\Drivers\AgentContainerLabel;
use App\Drivers\Routines\Actions\Data\InspectAgentContainer;
use App\Drivers\Routines\Data\AgentContainerObservation;
use App\Drivers\Routines\Data\AgentStartPlan;
use App\Drivers\Routines\Data\ContainerReference;
use App\Drivers\Routines\RoutineContainerOwnership;
use App\Drivers\Routines\TurnContainerPreparation;
use App\Sessions\SessionDriverLock;

final readonly class HandleInspectAgentContainer
{
    public function __construct(
        private DockerApi $docker,
        private ContainerOwnership $ownership,
        private RoutineContainerOwnership $routineOwnership,
        private SessionDriverLock $locks,
        private TurnContainerPreparation $turns,
    ) {}

    public function run(InspectAgentContainer $action): ActionResult
    {
        $plan = $action->plan;
        $observation = $this->locks->within($plan->turn->sessionId, fn () => $this->inspect($plan));

        return ActionResult::returned($observation);
    }

    private function inspect(AgentStartPlan $plan): AgentContainerObservation
    {
        $owner = $this->turns->read($plan->turn);
        $turn = $owner->turnOf($plan->turn->turnId)->getOrThrow(RoutineActionFailed::withCode('turn_unavailable'));
        $recordedId = $turn->container_id;
        $found = $this->docker->findContainer($recordedId ?? $plan->start->name);

        if ($found === null) {
            if ($this->cannotCreateContainer($recordedId, $plan)) {
                throw RoutineActionFailed::withCode('bound_container_unavailable');
            }

            return AgentContainerObservation::from(['container' => null, 'needsStart' => true]);
        }

        if ($this->hasDifferentRecordedContainer($recordedId, $found)) {
            throw RoutineActionFailed::withCode('bound_container_changed');
        }

        if (! $this->matches($plan, $found)) {
            throw RoutineActionFailed::withCode('container_ownership_changed');
        }

        $container = ContainerReference::adopted($found->id, $plan->start);

        return AgentContainerObservation::from([
            'container' => $container,
            'needsStart' => $found->state->isCreatedOnly(),
        ]);
    }

    private function matches(AgentStartPlan $plan, ContainerInspection $found): bool
    {
        $input = $plan->turn;
        $start = $plan->start->transport();
        $creator = $this->ownership->hasCreatorOperation($found) || $this->routineOwnership->recognizes($found);

        return $creator && $found->hasLabel(AgentContainerLabel::TURN_LABEL, $input->turnId)
            && $found->hasLabel(AgentContainerLabel::SESSION_LABEL, $input->sessionId)
            && $found->matchesStart($start->digest());
    }

    /** @phpstan-assert-if-false =null $recordedId */
    private function cannotCreateContainer(
        string|null $recordedId,
        \App\Drivers\Routines\Data\AgentStartPlan $plan,
    ): bool
    {
        return $recordedId !== null || ! $plan->canCreate;
    }

    /** @phpstan-assert-if-true !=null $recordedId */
    private function hasDifferentRecordedContainer(
        string|null $recordedId,
        \App\Docker\Dtos\ContainerInspection $found,
    ): bool
    {
        return $recordedId !== null && $found->id !== $recordedId;
    }
}
