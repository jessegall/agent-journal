<?php

declare(strict_types=1);

namespace App\Accounts\Routines\Actions;

use App\Accounts\Routines\Actions\Data\FindSignInContainer;
use App\Accounts\Routines\Data\SignInHost;
use App\Accounts\Routines\Data\SignInInput;
use App\Accounts\Routines\Data\SignInPlan;
use App\Accounts\Routines\SignInContainerPreparation;
use App\Accounts\SignInAttemptLock;
use App\Bus\Routines\ActionResult;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Docker\Contracts\DockerApi;
use App\Docker\Dtos\ContainerInspection;
use App\Drivers\Routines\Data\ContainerReference;
use App\Drivers\Routines\RoutineContainerOwnership;

final readonly class HandleFindSignInContainer
{
    public function __construct(
        private DockerApi $docker,
        private RoutineContainerOwnership $routines,
        private SignInAttemptLock $lock,
        private SignInContainerPreparation $preparation,
    ) {}

    public function run(FindSignInContainer $action): ActionResult
    {
        $plan = $action->plan;
        $found = $this->lock->within($plan->attempt->attemptId, fn () => $this->find($plan));

        return ActionResult::returned($found);
    }

    public function inspect(string $containerId, SignInInput $input): ContainerInspection|null
    {
        $found = $this->docker->findContainer($containerId);

        if ($this->hasUnexpectedContainer($found, $containerId, $input)) {
            throw RoutineActionFailed::withCode('sign_in_ownership_changed');
        }

        return $found;
    }

    public function owns(ContainerInspection $found, SignInInput $input): bool
    {
        return $found->hasLabel(SignInContainerPreparation::ATTEMPT_LABEL, $input->attemptId)
            && $this->routines->ownsRecordedStart($found) && $this->routines->isVerified();
    }

    private function find(SignInPlan $plan): SignInHost
    {
        $attempt = $this->preparation->live($plan->attempt);
        $bound = $attempt->container_id;
        $found = $this->docker->findContainer($bound ?? $plan->start->name);

        if ($found === null) {
            if ($bound !== null) {
                throw RoutineActionFailed::withCode('sign_in_container_unavailable');
            }

            return SignInHost::missing();
        }

        if ($this->hasUnusableContainer($bound, $found, $plan)) {
            throw RoutineActionFailed::withCode('sign_in_ownership_changed');
        }

        $container = ContainerReference::adopted($found->id, $plan->start);

        return SignInHost::found($container, $found->state);
    }

    /** @phpstan-assert-if-true !=null $found */
    private function hasUnexpectedContainer(
        \App\Docker\Dtos\ContainerInspection|null $found,
        string $containerId,
        \App\Accounts\Routines\Data\SignInInput $input,
    ): bool
    {
        return $found !== null && ($found->id !== $containerId || ! $this->owns($found, $input));
    }

    private function hasUnusableContainer(
        string|null $bound,
        \App\Docker\Dtos\ContainerInspection $found,
        \App\Accounts\Routines\Data\SignInPlan $plan,
    ): bool
    {
        return ($bound !== null && $bound !== $found->id) || ! $this->owns($found, $plan->attempt)
            || ! $found->matchesStart($plan->start->digest());
    }
}
