<?php

declare(strict_types=1);

namespace App\Accounts\Routines\Actions;

use App\Accounts\Routines\Actions\Data\AdoptSignInContainer;
use App\Accounts\Routines\SignInContainerPreparation;
use App\Accounts\SignInAttemptLock;
use App\Bus\Routines\ActionResult;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Drivers\Routines\Data\ContainerReference;

final readonly class HandleAdoptSignInContainer
{
    public function __construct(
        private SignInAttemptLock $lock,
        private SignInContainerPreparation $preparation,
        private HandleFindSignInContainer $finder,
    ) {}

    public function run(AdoptSignInContainer $action): ActionResult
    {
        $plan = $action->plan;
        $input = $plan->attempt;
        $container = $this->lock->within($input->attemptId, fn () => $this->adopt($action));

        return ActionResult::returned($container);
    }

    private function adopt(AdoptSignInContainer $action): ContainerReference
    {
        $input = $action->plan->attempt;
        $this->preparation->live($input);
        $container = $action->found->container;

        if ($container === null) {
            throw RoutineActionFailed::withCode('sign_in_container_unavailable');
        }

        $found = $this->finder->inspect($container->id, $input);

        if ($this->hasNoMatchingContainer($found, $container)) {
            throw RoutineActionFailed::withCode('sign_in_container_unavailable');
        }

        return $container;
    }

    /** @phpstan-assert-if-false !=null $found */
    private function hasNoMatchingContainer(
        \App\Docker\Dtos\ContainerInspection|null $found,
        \App\Drivers\Routines\Data\ContainerReference $container,
    ): bool
    {
        return $found === null || ! $found->matchesStart($container->digest());
    }
}
