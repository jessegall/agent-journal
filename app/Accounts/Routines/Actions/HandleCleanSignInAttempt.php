<?php

declare(strict_types=1);

namespace App\Accounts\Routines\Actions;

use App\Accounts\Models\SignInAttempt;
use App\Accounts\Routines\Actions\Data\CleanSignInAttempt;
use App\Accounts\Routines\Data\SignInInput;
use App\Accounts\Routines\SignInContainerPreparation;
use App\Accounts\Routines\SignInFolderService;
use App\Accounts\SignInAttemptLock;
use App\Bus\Routines\ActionIdentity;
use App\Bus\Routines\ActionResult;
use App\Bus\Routines\Enums\ActionDirection;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Docker\Contracts\DockerApi;
use App\Docker\Dtos\ContainerInspection;
use App\Drivers\Routines\Actions\RemoveVerifiedContainer;

final readonly class HandleCleanSignInAttempt
{
    public function __construct(
        private SignInAttemptLock $lock,
        private DockerApi $docker,
        private RemoveVerifiedContainer $remover,
        private HandleFindSignInContainer $finder,
        private SignInContainerPreparation $preparation,
        private SignInFolderService $folders,
    ) {}

    public function run(CleanSignInAttempt $action, ActionIdentity $identity): ActionResult
    {
        $this->lock->within($action->attempt->attemptId, fn () => $this->settle($action, $identity->direction));
        $creator = $action->folderEntryId;

        if ($creator === null) {
            return ActionResult::returned(null);
        }

        return ActionResult::discharging(null, new ActionIdentity($creator, ActionDirection::Forward));
    }

    public function cleanTerminal(CleanSignInAttempt $action): void
    {
        $this->lock->within($action->attempt->attemptId, fn () => $this->settle($action, ActionDirection::Forward));
    }

    private function settle(CleanSignInAttempt $action, ActionDirection $direction): void
    {
        $attempt = $this->preparation->attempt($action->attempt);

        if ($this->shouldCloseAttempt($direction, $attempt)) {
            $attempt->failContainer();
        }

        $this->clean($attempt, $action);
    }

    private function clean(SignInAttempt $attempt, CleanSignInAttempt $action): void
    {

        if ($attempt->isLive()) {
            return;
        }

        $removed = $this->remover->removeTemporary(fn () => $this->inspect($attempt, $action));

        if (! $removed) {
            throw RoutineActionFailed::withCode('sign_in_stop_unavailable');
        }

        $this->folders->remove($attempt);
    }

    private function inspect(SignInAttempt $attempt, CleanSignInAttempt $action): ContainerInspection|null
    {
        $container = $action->container;
        $id = $container === null ? $attempt->container_id : $container->id;
        $input = $action->attempt;

        if ($id !== null) {
            return $this->finder->inspect($id, $input);
        }

        return $this->findByName($attempt, $input);
    }

    private function findByName(SignInAttempt $attempt, SignInInput $input): ContainerInspection|null
    {
        $name = SignInContainerPreparation::nameOf($attempt);
        $found = $this->docker->findContainer($name);

        if ($this->hasForeignContainer($found, $input)) {
            throw RoutineActionFailed::withCode('sign_in_ownership_changed');
        }

        return $found;
    }

    private function shouldCloseAttempt(
        \App\Bus\Routines\Enums\ActionDirection $direction,
        \App\Accounts\Models\SignInAttempt $attempt,
    ): bool
    {
        return $direction === ActionDirection::Undo && $attempt->isLive();
    }

    /** @phpstan-assert-if-true !=null $found */
    private function hasForeignContainer(
        \App\Docker\Dtos\ContainerInspection|null $found,
        \App\Accounts\Routines\Data\SignInInput $input,
    ): bool
    {
        return $found !== null && ! $this->finder->owns($found, $input);
    }
}
