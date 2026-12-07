<?php

declare(strict_types=1);

namespace App\Accounts\Routines\Actions;

use App\Accounts\Commands\WatchSignIn\WatchSignInCommand;
use App\Accounts\Models\SignInAttempt;
use App\Accounts\Routines\Actions\Data\BindSignInContainer;
use App\Accounts\Routines\SignInContainerPreparation;
use App\Accounts\SignInAttemptLock;
use App\Bus\Contracts\JournalCommandDispatcher;
use App\Bus\Enums\CommandEntry;
use App\Bus\Routines\ActionIdentity;
use App\Bus\Routines\ActionResult;
use App\Bus\Routines\Enums\ActionDirection;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Docker\Dtos\ContainerInspection;

final readonly class HandleBindSignInContainer
{
    public function __construct(
        private SignInAttemptLock $lock,
        private SignInContainerPreparation $preparation,
        private HandleFindSignInContainer $finder,
        private JournalCommandDispatcher $bus,
    ) {}

    public function run(BindSignInContainer $action): ActionResult
    {
        $this->lock->within($action->attempt->attemptId, fn () => $this->bind($action));
        $creator = $action->container->createdBy;

        if ($creator === null) {
            return ActionResult::returned(null);
        }

        return ActionResult::discharging(null, new ActionIdentity($creator, ActionDirection::Forward));
    }

    private function bind(BindSignInContainer $action): void
    {
        $input = $action->attempt;
        $attempt = $this->preparation->live($input);
        $id = $action->container->id;
        $found = $this->finder->inspect($id, $input);

        if ($this->hasUnbindableContainer($found, $attempt, $id)) {
            throw RoutineActionFailed::withCode('sign_in_container_changed');
        }

        $command = new WatchSignInCommand($input->attemptId, $id);
        $bound = $this->bus->runAsJournal(CommandEntry::DriverWorker, 'sign-in watch', $command);

        if ($bound->getOrElse(false) !== true) {
            throw RoutineActionFailed::withCode('sign_in_ended');
        }
    }

    /** @phpstan-assert-if-false !=null $found */
    private function hasUnbindableContainer(
        ContainerInspection|null $found,
        SignInAttempt $attempt,
        string $id,
    ): bool {
        return $found === null || ($attempt->container_id !== null && $attempt->container_id !== $id);
    }
}
