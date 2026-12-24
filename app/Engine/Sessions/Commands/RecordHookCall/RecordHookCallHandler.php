<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\RecordHookCall;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Drivers\Enums\RunLifetime;
use App\Engine\Drivers\HookCall;
use App\Engine\Sessions\Data\RecordFileChangesData;
use App\Engine\Sessions\Dto\ObservedHookCall;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Models\DriverRunHookCall;
use App\Engine\Sessions\RunWorkReader;
use App\Engine\Shell\Dto\CreateProcessData;
use App\Engine\Shell\Models\Process;
use App\Engine\States\Enums\HookType;
use App\Mcp\SensitiveToolReader;

#[Handles(RecordHookCallCommand::class)]
final readonly class RecordHookCallHandler extends CommandHandler
{
    public function __construct(
        private ActorResolver $actors,
        private DriverRegistry $drivers,
        private SensitiveToolReader $sensitiveTools,
        private RunWorkReader $work,
    ) {}

    /**
     * Records the hook call on the driver run and gives it back; one that is recorded already is given back as it is.
     */
    public function handle(RecordHookCallCommand $command, DriverRun $run): DriverRunHookCall
    {
        $hookId = $command->call->hookId;

        foreach ($hookId->filter($run->hasHookCall(...)) as $recordedId) {
            return $run->getHookCall($recordedId);
        }

        return $this->record($command, $run);
    }

    /**
     * Records the hook call with the files the run's driver says it changed and the native child that did. A shell
     * command it lets through becomes a process only while the run works and nobody requested it to stop, and a
     * terminal's driver that ends its session ends the run when it says so.
     */
    private function record(RecordHookCallCommand $command, DriverRun $run): DriverRunHookCall
    {
        $hookCall = $run->listen($this->observedCallOf($command));
        $shells = $hookCall->startedShell($command->call)->filter($run->isActive(...));

        foreach ($shells as $shell) {
            Process::create($this->actors->actorOf($run->actor_id), $run, CreateProcessData::of($hookCall->id, $shell));
        }

        $run->recordFileChanges($this->changesOf($run, $command->call), $hookCall->native_subagent_key);

        if ($this->isEndedBy($run, $command->call)) {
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
     * The hook call with the answer it got, and whether its tool may hold a secret.
     */
    private function observedCallOf(RecordHookCallCommand $command): ObservedHookCall
    {
        return new ObservedHookCall(
            $command->call,
            $command->response,
            $this->sensitiveTools->isSensitive($command->call),
        );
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
