<?php

declare(strict_types=1);

namespace App\Drivers\Routines\Actions;

use App\Bus\Routines\ActionDirection;
use App\Bus\Routines\ActionIdentity;
use App\Bus\Routines\ActionResult;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Docker\ContainerOwnership;
use App\Docker\Contracts\DockerApi;
use App\Docker\Dtos\ContainerInspection;
use App\Docker\Support\ContainerDescriptor;
use App\Drivers\Routines\Data\ContainerReference;
use App\Drivers\Routines\Data\TurnInput;
use App\Drivers\Routines\RoutineContainerOwnership;
use App\Drivers\Routines\TurnContainerCredential;
use App\Drivers\Routines\TurnContainerPreparation;
use App\Sessions\SessionDriverLock;

final readonly class HandleRemoveOwnedContainer
{
    public function __construct(
        private DockerApi $docker,
        private ContainerOwnership $ownership,
        private RoutineContainerOwnership $routineOwnership,
        private SessionDriverLock $locks,
        private TurnContainerCredential $credentials,
        private TurnContainerPreparation $preparation,
    ) {}

    public function run(RemoveOwnedContainer $action): ActionResult
    {
        $container = $action->container;
        $turn = $this->credentials->turn($container->start);
        $this->locks->within($turn->sessionId, fn () => $this->remove($container, $turn));

        return ActionResult::returned(null);
    }

    private function remove(ContainerReference $container, TurnInput $input): void
    {
        $records = $this->preparation->read($input);
        $turn = $records->turn()->getOrElse(null);

        if ($turn !== null && $turn->container_id === $container->id) {
            return;
        }

        $found = $this->inspect($container);

        if ($found === null) {
            return;
        }

        if ($found->isRunning()) {
            $this->docker->stopContainer($container->id);
        }

        $stopped = $this->inspect($container);

        if ($stopped === null) {
            return;
        }

        if ($stopped->isRunning()) {
            throw RoutineActionFailed::withCode('container_stop_uncertain');
        }

        $this->locks->assertHeld($input->sessionId);
        $this->docker->removeStopped($container->id);
    }

    private function inspect(ContainerReference $container): ContainerInspection|null
    {
        $found = $this->docker->findContainer($container->id);

        if ($found === null) {
            return null;
        }

        if ($container->createdBy === null || $found->id !== $container->id || ! $this->ownership->isVerified()) {
            throw RoutineActionFailed::withCode('container_ownership_changed');
        }

        $creator = new ActionIdentity($container->createdBy, ActionDirection::Forward);

        $digest = $container->digest();

        $matchesDescriptor = $found->hasLabel(ContainerDescriptor::LABEL, $digest);

        if (! $this->routineOwnership->matches($found, $creator) || ! $matchesDescriptor) {
            throw RoutineActionFailed::withCode('container_ownership_changed');
        }

        return $found;
    }
}
