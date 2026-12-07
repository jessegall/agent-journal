<?php

declare(strict_types=1);

namespace App\Accounts\Routines;

use App\Accounts\Jobs\WatchSignIn;
use App\Accounts\Models\SignInAttempt;
use App\Accounts\Routines\Actions\ObserveSignInContainer;
use App\Accounts\Routines\Data\SignInInput;
use App\Accounts\Routines\Data\SignInNotice;
use App\Bus\Routines\Enums\RoutineStatus;
use App\Bus\Routines\Models\RoutineRun;
use App\Bus\Routines\ReadRoutineRun;
use App\Bus\Routines\RoutineAdmission;
use App\Bus\Routines\RoutineQueue;
use App\Bus\Routines\RoutineUpdateDelivery;
use App\Bus\Routines\RoutineWriter;
use Illuminate\Contracts\Bus\Dispatcher;

final readonly class SignInWorkflow
{
    public function __construct(
        private RoutineAdmission $admission,
        private RoutineWriter $writer,
        private RoutineUpdateDelivery $updates,
        private RoutineQueue $queue,
        private ObserveSignInContainer $observer,
        private Dispatcher $jobs,
    ) {}

    public function isEnabled(): bool
    {
        return $this->queue->isEnabled();
    }

    public function begin(SignInAttempt $attempt): void
    {
        $input = SignInInput::from(['attemptId' => $attempt->id]);
        $type = SignInContainerRoutine::type();
        $run = $this->admission->submit($type, $attempt->id, $input);
        $attempt->followContainerRoutine($run->id);
        $this->jobs->dispatch(new WatchSignIn($attempt->id));
    }

    public function poll(SignInAttempt $attempt): void
    {
        $run = $this->runOf($attempt);
        $id = $attempt->container_id;

        if ($this->hasNoRunnableAttempt($run, $id)) {
            return;
        }

        $observed = $this->observer->inspect($attempt, $id);

        $digest = $observed->digest ?? 'container-unavailable';

        if ($this->hasChangedObservation($digest, $attempt)) {
            $this->wake($run, $attempt, $digest);
        }
    }

    public function deferCleanup(SignInAttempt $attempt): bool
    {
        $run = $this->runOf($attempt);

        if ($this->hasNoRunnableSignIn($run)) {
            return false;
        }

        $digest = 'ended-'.$attempt->status->value;
        $this->wake($run, $attempt, $digest);

        return true;
    }

    public function hasFailed(SignInAttempt $attempt): bool
    {
        $run = $this->runOf($attempt);

        return $run !== null && ($run->status === RoutineStatus::Failed || $run->status === RoutineStatus::Blocked);
    }

    private function wake(RoutineRun $run, SignInAttempt $attempt, string $digest): void
    {
        $input = SignInNotice::from(['attemptId' => $attempt->id, 'digest' => $digest]);
        $method = SignInContainerRoutine::noticeType();
        $key = hash('sha256', serialize([$attempt->observation_digest, $digest]));
        $this->writer->write(fn () => $this->updates->accept($run, $key, $method, $input));
    }

    private function runOf(SignInAttempt $attempt): RoutineRun|null
    {
        $type = SignInContainerRoutine::type();

        return ReadRoutineRun::forSubject($attempt->container_run_id, $type, $attempt->id);
    }

    private function hasChangedObservation(string $digest, \App\Accounts\Models\SignInAttempt $attempt): bool
    {
        return $digest !== $attempt->observation_digest;
    }

    /**
     * @phpstan-assert-if-false !=null $run
     * @phpstan-assert-if-false !=null $id
     */
    private function hasNoRunnableAttempt(
        \App\Bus\Routines\Models\RoutineRun|null $run = null,
        string|null $id = null,
    ): bool
    {
        return $run === null || $id === null || ! $run->status->isRunnable();
    }

    /** @phpstan-assert-if-false !=null $run */
    private function hasNoRunnableSignIn(\App\Bus\Routines\Models\RoutineRun|null $run = null): bool
    {
        return $run === null || ! $run->status->isRunnable();
    }
}
