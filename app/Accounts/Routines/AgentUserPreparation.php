<?php

declare(strict_types=1);

namespace App\Accounts\Routines;

use App\Accounts\AgentUserService;
use App\Accounts\Enums\SignInStatus;
use App\Accounts\Jobs\WatchSignIn;
use App\Accounts\Models\SignInAttempt;
use App\Accounts\Routines\Data\ProbeInput;
use App\Accounts\Routines\Data\ProbeNotice;
use App\Accounts\Routines\Data\RunningProbe;
use App\Bus\Routines\Models\RoutineRun;
use App\Bus\Routines\ReadRoutineRun;
use App\Bus\Routines\RoutineAdmission;
use App\Bus\Routines\RoutinePayload;
use App\Bus\Routines\RoutineQueue;
use App\Bus\Routines\RoutineUpdateDelivery;
use App\Bus\Routines\RoutineWriter;
use App\Drivers\Routines\Actions\InspectTemporaryContainer;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Bus\Dispatcher;

final readonly class AgentUserPreparation
{
    private const int START_POSITION = 4;

    public function __construct(
        private AgentUserService $users,
        private RoutineAdmission $admission,
        private RoutineQueue $queue,
        private RoutineWriter $writer,
        private RoutinePayload $payload,
        private RoutineUpdateDelivery $updates,
        private InspectTemporaryContainer $inspection,
        private Dispatcher $jobs,
    ) {}

    public function isEnabled(): bool
    {
        return $this->queue->isEnabled();
    }

    public function begin(SignInAttempt $attempt): void
    {
        $owner = $this->users->cachedOwner();

        if ($owner->isDefined()) {
            $attempt->acceptVolumeOwner($owner->get());

            return;
        }

        $this->submitProbe($attempt);
    }

    private function submitProbe(SignInAttempt $attempt): void
    {
        $type = AgentUserProbeRoutine::type();
        $input = ProbeInput::from(['attemptId' => $attempt->id]);
        $run = $this->admission->submit($type, $attempt->id, $input);
        $attempt->awaitVolumeOwner($run->id);
        $this->jobs->dispatch(new WatchSignIn($attempt->id));
    }

    public function poll(SignInAttempt $attempt): void
    {
        $run = $this->runOf($attempt);

        if ($run !== null) {
            $this->observe($run);
        }
    }

    private function observe(RoutineRun $run): void
    {
        $running = $this->started($run);

        if ($running === null || $running->deadline()->lessThanOrEqualTo(CarbonImmutable::now())) {
            return;
        }

        $found = $this->inspection->findOwned($running->container);

        if ($found === null || ! $found->state->hasExited()) {
            return;
        }

        $notice = ProbeNotice::from(['containerId' => $found->id]);
        $this->writer->write(fn () => $this->accept($run, $running, $notice));
    }

    public function finish(SignInAttempt $attempt): bool
    {
        $run = $this->runOf($attempt);

        if ($run === null || $run->status->isRunnable()) {
            return true;
        }

        $owner = $this->ownerOf($run);

        if ($owner !== null) {
            $attempt->acceptVolumeOwner($owner);
        } else {
            $attempt->end(SignInStatus::Failed, 'The account folder owner could not be found.');
        }

        return false;
    }

    private function runOf(SignInAttempt $attempt): RoutineRun|null
    {
        $type = AgentUserProbeRoutine::type();

        return ReadRoutineRun::forSubject($attempt->uid_probe_run_id, $type, $attempt->id);
    }

    private function ownerOf(RoutineRun $run): int|null
    {
        if (! $run->hasResult()) {
            return null;
        }

        $owner = $this->payload->completed($run, ['int']);

        if (is_int($owner)) {
            return $owner;
        }

        return null;
    }

    private function started(RoutineRun $run): RunningProbe|null
    {
        if (! $run->status->isRunnable()) {
            return null;
        }

        $started = $this->payload->recordedAt($run, self::START_POSITION, [RunningProbe::class]);

        if ($started instanceof RunningProbe) {
            return $started;
        }

        return null;
    }

    private function accept(RoutineRun $run, RunningProbe $running, ProbeNotice $notice): void
    {
        if ($running->deadline()->greaterThan(CarbonImmutable::now())) {
            $this->updates->accept($run, 'probe-exited', AgentUserProbeRoutine::noticeType(), $notice);
        }
    }
}
