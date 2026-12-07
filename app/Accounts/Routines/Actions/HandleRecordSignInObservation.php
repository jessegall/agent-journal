<?php

declare(strict_types=1);

namespace App\Accounts\Routines\Actions;

use App\Accounts\Commands\WatchSignIn\WatchSignInCommand;
use App\Accounts\Routines\Actions\Data\RecordSignInObservation;
use App\Accounts\Routines\Data\SignInProgress;
use App\Accounts\Routines\SignInContainerPreparation;
use App\Accounts\SignInAttemptLock;
use App\Bus\Contracts\JournalCommandDispatcher;
use App\Bus\Enums\CommandEntry;
use App\Bus\Routines\ActionResult;
use App\Bus\Routines\Exceptions\RoutineActionFailed;

final readonly class HandleRecordSignInObservation
{
    public function __construct(
        private SignInAttemptLock $lock,
        private SignInContainerPreparation $preparation,
        private ObserveSignInContainer $observer,
        private JournalCommandDispatcher $bus,
    ) {}

    public function run(RecordSignInObservation $action): ActionResult
    {
        $progress = $this->lock->within($action->attempt->attemptId, fn () => $this->record($action));

        return ActionResult::returned($progress);
    }

    private function record(RecordSignInObservation $action): SignInProgress
    {
        $attempt = $this->preparation->attempt($action->attempt);

        if (! $attempt->isLive()) {
            return $attempt->progress;
        }

        $observed = $this->observer->inspect($attempt, $action->container->id);

        if ($observed === null) {
            throw RoutineActionFailed::withCode('sign_in_container_unavailable');
        }

        $command = new WatchSignInCommand($attempt->id, null, $observed);
        $this->bus->runAsJournal(CommandEntry::DriverWorker, 'sign-in watch', $command);

        return $attempt->refresh()->progress;
    }
}
