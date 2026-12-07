<?php

declare(strict_types=1);

namespace App\Drivers\Routines;

use App\Bus\Routines\Enums\RoutineStatus;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Bus\Routines\Models\RoutineRun;
use App\Bus\Routines\RoutineAdmission;
use App\Bus\Routines\RoutineQueue;
use App\Bus\Routines\RoutineUpdateDelivery;
use App\Bus\Routines\RoutineWriter;
use App\Drivers\Routines\Actions\HandleFindWorkContainer;
use App\Drivers\Routines\Data\SessionInput;
use App\Drivers\Routines\Data\WorkHostNotice;
use App\Drivers\Routines\Data\WorkHostObservation;
use App\Sessions\SessionDriverLock;

final readonly class SessionWorkHost
{
    public function __construct(
        private SessionDriverLock $locks,
        private RoutineWriter $writer,
        private RoutineAdmission $admission,
        private RoutineUpdateDelivery $updates,
        private RoutineQueue $queue,
        private HandleFindWorkContainer $finder,
        private WorkContainerPreparation $preparation,
    ) {}

    public function isEnabled(): bool
    {
        return $this->queue->isEnabled();
    }

    public function request(SessionInput $input): string|null
    {
        if (! $this->isEnabled()) {
            return null;
        }

        return $this->locks->whenAvailable($input->sessionId, fn () => $this->resolve($input))->getOrElse(null);
    }

    public function notifyEnd(SessionInput $input): bool
    {
        if (! $this->isEnabled()) {
            return false;
        }

        return $this->locks->within($input->sessionId, fn () => $this->end($input));
    }

    private function end(SessionInput $input): bool
    {
        $ended = $this->preparation->session($input);
        $run = $this->routineFor($input);

        if ($run !== null) {
            $this->wake($run, $input, $ended->work_container_generation, 'session-ended');
        }

        return $run !== null;
    }

    private function resolve(SessionInput $input): string|null
    {
        $session = $this->preparation->session($input);

        if (! $session->isTakingTurns()) {
            throw RoutineActionFailed::withCode('session_ended');
        }

        $found = $this->finder->find($input);

        if ($this->hasPublishedRunningContainer($found)) {
            return $found->id;
        }

        $run = $this->routineFor($input);

        if ($run === null) {
            $this->submit($input);

            return null;
        }

        if (! $run->status->isRunnable()) {
            throw RoutineActionFailed::withCode('work_container_unavailable');
        }

        if ($run->status === RoutineStatus::Waiting) {
            $this->wake($run, $input, $found->generation, "work-host-{$found->generation}");
        }

        return null;
    }

    private function routineFor(SessionInput $input): RoutineRun|null
    {
        return $this->admission->find(SessionWorkContainerRoutine::type(), $input->sessionId);
    }

    private function submit(SessionInput $input): void
    {
        $type = SessionWorkContainerRoutine::type();
        $this->writer->write(fn () => $this->admission->submit($type, $input->sessionId, $input));
    }

    private function wake(RoutineRun $run, SessionInput $input, int $generation, string $key): void
    {
        $notice = WorkHostNotice::from(['session' => $input, 'generation' => $generation]);
        $type = SessionWorkContainerRoutine::noticeType();
        $this->writer->write(fn () => $this->updates->accept($run, $key, $type, $notice));
    }

    private function hasPublishedRunningContainer(WorkHostObservation $found): bool
    {
        return $found->isPublished && $found->isRunning;
    }
}
