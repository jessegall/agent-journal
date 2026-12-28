<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Drivers\Enums\RunLifetime;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\SensitiveToolReader;
use App\Engine\Sessions\Data\RecordFileChangesData;
use App\Engine\Sessions\Dto\ObservedHookCall;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Models\DriverRunHookCall;
use App\Engine\Shell\Dto\CreateProcessData;
use App\Engine\Shell\Models\Process;
use App\Engine\States\Enums\HookType;

/**
 * What the commands that record hook calls share: each call is written down on its run once, with the process it starts
 * and the files it changed.
 */
abstract readonly class HookCallRecordHandler extends CommandHandler
{
    public function __construct(
        private ActorResolver $actors,
        private DriverRegistry $drivers,
        private SensitiveToolReader $sensitiveTools,
        private RunWorkReader $work,
    ) {}

    /**
     * Records the hook call on the run and gives it back; one that is recorded already is given back as it is.
     */
    protected function record(DriverRun $run, HookCall $call, HookResponse $response): DriverRunHookCall
    {
        foreach ($call->hookId->filter($run->hasHookCall(...)) as $recordedId) {
            return $run->getHookCall($recordedId);
        }

        return $this->recordNew($run, $call, $response);
    }

    /**
     * Records the hook call with the files the run's driver says it changed and the native child that did. A shell
     * command it lets through becomes a process only while the run works and nobody requested it to stop, and a
     * terminal's driver that ends its session ends the run when it says so.
     */
    protected function recordNew(DriverRun $run, HookCall $call, HookResponse $response): DriverRunHookCall
    {
        $hookCall = $run->listen(new ObservedHookCall($call, $response, $this->sensitiveTools->isSensitive($call)));
        $shells = $hookCall->startedShell($call)->filter($run->isActive(...));

        foreach ($shells as $shell) {
            Process::create($this->actors->actorOf($run->actor_id), $run, CreateProcessData::of($hookCall->id, $shell));
        }

        $run->recordFileChanges($this->changesOf($run, $call), $hookCall->native_key);

        if ($this->isEndedBy($run, $call)) {
            $run->end();
        }

        return $hookCall;
    }

    /**
     * Whether the call ends the run of a terminal, as its driver says what ends one.
     */
    private function isEndedBy(DriverRun $run, HookCall $call): bool
    {
        if (! $run->type->is(DriverRunType::Terminal) || ! $call->isOf(HookType::SessionEnded)) {
            return false;
        }

        return match ($run->driver::lifetime()) {
            RunLifetime::Turn => false,
            RunLifetime::Session => true,
            RunLifetime::Work => ! $this->work->hasWorkLeft($run),
        };
    }

    /**
     * The files the hook call changed, as the file watcher of the run's driver reads them.
     *
     * @param  DriverRun  $run
     * @param  HookCall  $call
     * @return RecordFileChangesData
     */
    private function changesOf(DriverRun $run, HookCall $call): RecordFileChangesData
    {
        $changes = $this->drivers->fileWatcherFor($run->driver)->changesOf($call);

        return RecordFileChangesData::new($changes);
    }
}
