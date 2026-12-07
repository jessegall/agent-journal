<?php

declare(strict_types=1);

namespace App\Drivers\Routines\Actions;

use App\Bus\Routines\ActionResult;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Docker\Contracts\DockerApi;
use App\Drivers\Routines\Actions\Data\RemoveStoppedWorkContainer;
use App\Drivers\Routines\Data\SessionInput;
use App\Drivers\Routines\Data\WorkHostObservation;
use App\Sessions\SessionDriverLock;

final readonly class HandleRemoveStoppedWorkContainer
{
    public function __construct(
        private DockerApi $docker,
        private HandleFindWorkContainer $finder,
        private SessionDriverLock $locks,
    ) {}

    public function run(RemoveStoppedWorkContainer $action): ActionResult
    {
        $session = $action->session;
        $this->locks->within($session->sessionId, fn () => $this->remove($session, $action->observed));

        return ActionResult::returned(null);
    }

    private function remove(SessionInput $session, WorkHostObservation $previous): void
    {
        $current = $this->finder->find($session);
        $id = $current->id;

        if ($id === null) {
            return;
        }

        if ($this->hasChangedWorkContainer($current, $id, $previous)) {
            throw RoutineActionFailed::withCode('work_container_changed');
        }

        $this->locks->assertHeld($session->sessionId);
        $this->docker->removeStopped($id);
    }

    private function hasChangedWorkContainer(
        \App\Drivers\Routines\Data\WorkHostObservation $current,
        string $id,
        \App\Drivers\Routines\Data\WorkHostObservation $previous,
    ): bool
    {
        return $current->isRunning || $id !== $previous->id || $current->generation !== $previous->generation;
    }
}
