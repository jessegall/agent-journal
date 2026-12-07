<?php

declare(strict_types=1);

namespace App\Drivers\Routines\Actions;

use App\Agents\Models\AgentSession;
use App\Bus\Routines\ActionResult;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Docker\Contracts\DockerApi;
use App\Docker\Dtos\ContainerInspection;
use App\Drivers\AgentContainerService;
use App\Drivers\Routines\Actions\Data\FindWorkContainer;
use App\Drivers\Routines\Data\SessionInput;
use App\Drivers\Routines\Data\WorkHostObservation;
use App\Drivers\Routines\WorkContainerOwnership;
use App\Drivers\Routines\WorkContainerPreparation;
use App\Sessions\SessionDriverLock;

final readonly class HandleFindWorkContainer
{
    public function __construct(
        private DockerApi $docker,
        private SessionDriverLock $locks,
        private WorkContainerOwnership $ownership,
        private WorkContainerPreparation $preparation,
    ) {}

    public function run(FindWorkContainer $action): ActionResult
    {
        return ActionResult::returned($this->find($action->session));
    }

    public function find(SessionInput $input): WorkHostObservation
    {
        return $this->locks->within($input->sessionId, fn () => $this->observe($input));
    }

    public function inspectOwned(string $id, SessionInput $input): ContainerInspection|null
    {
        $this->locks->assertHeld($input->sessionId);
        $found = $this->docker->findContainer($id);

        if ($this->hasUnexpectedContainer($found, $id, $input)) {
            throw RoutineActionFailed::withCode('work_container_ownership_changed');
        }

        return $found;
    }

    private function observe(SessionInput $input): WorkHostObservation
    {
        $session = $this->preparation->session($input);

        if (! $session->isTakingTurns()) {
            return $this->observation($session);
        }

        $id = $session->work_container_id;

        if ($id !== null) {
            $found = $this->inspectOwned($id, $input);

            return $this->observation($session, $found);
        }

        $name = AgentContainerService::workContainerName($session);
        $found = $this->docker->findContainer($name);

        if ($this->hasUnusableContainer($found, $input)) {
            throw RoutineActionFailed::withCode('work_container_ownership_changed');
        }

        return $this->observation($session, $found);
    }

    private function canUse(ContainerInspection $found, SessionInput $input): bool
    {
        return $this->ownership->owns($found, $input->sessionId) && $this->ownership->isVerified();
    }

    private function observation(AgentSession $session, ContainerInspection|null $found = null): WorkHostObservation
    {
        return WorkHostObservation::from([
            'id' => $found?->id,
            'generation' => $session->work_container_generation,
            'isRunning' => $found?->isRunning() === true,
            'isPublished' => $found !== null && $session->work_container_id === $found->id,
        ]);
    }

    /** @phpstan-assert-if-true !=null $found */
    private function hasUnexpectedContainer(
        \App\Docker\Dtos\ContainerInspection|null $found,
        string $id,
        \App\Drivers\Routines\Data\SessionInput $input,
    ): bool
    {
        return $found !== null && ($found->id !== $id || ! $this->canUse($found, $input));
    }

    /** @phpstan-assert-if-true !=null $found */
    private function hasUnusableContainer(
        \App\Docker\Dtos\ContainerInspection|null $found,
        \App\Drivers\Routines\Data\SessionInput $input,
    ): bool
    {
        return $found !== null && ! $this->canUse($found, $input);
    }
}
