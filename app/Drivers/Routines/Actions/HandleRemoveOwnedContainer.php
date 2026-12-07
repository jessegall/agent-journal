<?php

declare(strict_types=1);

namespace App\Drivers\Routines\Actions;

use App\Accounts\Routines\Data\SignInInput;
use App\Accounts\Routines\SignInContainerPreparation;
use App\Accounts\SignInAttemptLock;
use App\Bus\Routines\ActionIdentity;
use App\Bus\Routines\ActionResult;
use App\Bus\Routines\Enums\ActionDirection;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Docker\ContainerOwnership;
use App\Docker\Contracts\DockerApi;
use App\Docker\Dtos\ContainerInspection;
use App\Docker\Support\ContainerDescriptor;
use App\Drivers\Routines\Actions\Data\RemoveOwnedContainer;
use App\Drivers\Routines\Data\ContainerReference;
use App\Drivers\Routines\Data\SessionInput;
use App\Drivers\Routines\RoutineContainerOwnership;
use App\Drivers\Routines\TurnContainerCredential;
use App\Drivers\Routines\TurnContainerPreparation;
use App\Drivers\Routines\WorkContainerPreparation;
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
        private WorkContainerPreparation $work,
        private RemoveVerifiedContainer $remover,
        private SignInAttemptLock $attemptLock,
        private SignInContainerPreparation $signIn,
    ) {}

    public function run(RemoveOwnedContainer $action): ActionResult
    {
        $this->removeFromScope($action->container);

        return ActionResult::returned(null);
    }

    private function removeFromScope(ContainerReference $container): void
    {
        $start = $container->start;
        $signIn = $start->signIn();

        if ($signIn !== null) {
            $this->attemptLock->within($signIn->attemptId, fn () => $this->removeUnboundSignIn($container, $signIn));

            return;
        }

        if (! $start->isBoundToSession()) {
            $this->removeTemporary($container);

            return;
        }

        $session = $start->session();
        $this->locks->within($session->sessionId, fn () => $this->remove($container, $session));
    }

    private function removeUnboundSignIn(ContainerReference $container, SignInInput $input): void
    {
        $attempt = $this->signIn->read($input)->getOrElse(null);

        if ($this->isAttemptContainer($attempt, $container)) {
            return;
        }

        if ($attempt?->isLive()) {
            $attempt->failContainer();
        }

        $this->removeTemporary($container);
    }

    private function removeTemporary(ContainerReference $container): void
    {
        if (! $this->remover->removeTemporary(fn () => $this->inspect($container))) {
            throw RoutineActionFailed::withCode('container_stop_uncertain');
        }
    }

    private function remove(ContainerReference $container, SessionInput $input): void
    {
        if ($this->wasPublished($container, $input)) {
            return;
        }

        $removed = $this->remover->remove($input->sessionId, fn () => $this->inspect($container));

        if (! $removed) {
            throw RoutineActionFailed::withCode('container_stop_uncertain');
        }
    }

    private function wasPublished(ContainerReference $container, SessionInput $input): bool
    {
        if ($container->start->credential !== null) {
            $turn = $this->credentials->turn($container->start);
            $records = $this->preparation->read($turn);
            $owner = $records->turnOf($turn->turnId)->getOrElse(null);

            return $owner !== null && $owner->container_id === $container->id;
        }

        $session = $this->work->read($input)->getOrElse(null);

        return $session !== null && $session->work_container_id === $container->id;
    }

    private function inspect(ContainerReference $container): ContainerInspection|null
    {
        $found = $this->docker->findContainer($container->id);

        if ($found === null) {
            return null;
        }

        if ($this->hasNoVerifiedCreator($container, $found)) {
            throw RoutineActionFailed::withCode('container_ownership_changed');
        }

        $creator = new ActionIdentity($container->createdBy, ActionDirection::Forward);

        $digest = $container->digest();

        $matchesDescriptor = $found->hasLabel(ContainerDescriptor::LABEL, $digest);

        if ($this->hasMismatchedOwnership($found, $creator, $matchesDescriptor)) {
            throw RoutineActionFailed::withCode('container_ownership_changed');
        }

        return $found;
    }

    private function isAttemptContainer(
        \App\Accounts\Models\SignInAttempt|null $attempt,
        \App\Drivers\Routines\Data\ContainerReference $container,
    ): bool
    {
        return $attempt?->container_id === $container->id;
    }

    private function hasNoVerifiedCreator(
        \App\Drivers\Routines\Data\ContainerReference $container,
        \App\Docker\Dtos\ContainerInspection $found,
    ): bool
    {
        return $container->createdBy === null || $found->id !== $container->id || ! $this->ownership->isVerified();
    }

    private function hasMismatchedOwnership(
        \App\Docker\Dtos\ContainerInspection $found,
        \App\Bus\Routines\ActionIdentity $creator,
        bool $matchesDescriptor,
    ): bool
    {
        return ! $this->routineOwnership->matches($found, $creator) || ! $matchesDescriptor;
    }
}
