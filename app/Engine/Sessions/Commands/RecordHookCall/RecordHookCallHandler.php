<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\RecordHookCall;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Drivers\HookCall;
use App\Engine\Sessions\Data\RecordFileChangesData;
use App\Engine\Sessions\Dto\ObservedHookCall;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Models\DriverRunHookCall;
use App\Engine\Shell\Dto\CreateProcessData;
use App\Engine\Shell\Models\Process;
use App\Mcp\SensitiveToolReader;

#[Handles(RecordHookCallCommand::class)]
final readonly class RecordHookCallHandler extends CommandHandler
{
    public function __construct(
        private ActorResolver $actors,
        private DriverRegistry $drivers,
        private SensitiveToolReader $sensitiveTools,
    ) {}

    /**
     * Records the hook call on the driver run, with the files the run's driver says it changed and the native child that
     * did, and gives it back; a shell command it lets through becomes a process only while the run works and nobody
     * requested it to stop, and a terminal's driver that ends its session ends the run once nothing keeps it open.
     */
    public function handle(RecordHookCallCommand $command, DriverRun $run): DriverRunHookCall
    {
        $hookCall = $run->listen($this->observedCallOf($command));
        $shells = $hookCall->startedShell($command->call)->filter($run->isActive(...));

        foreach ($shells as $shell) {
            Process::create($this->actors->actorOf($run->actor_id), $run, CreateProcessData::of($hookCall->id, $shell));
        }

        $run->recordFileChanges($this->changesOf($run, $command->call), $hookCall->native_subagent_key);

        if ($run->isEndedBy($command->call) && ! $this->keepsOpen($run)) {
            $run->end();
        }

        return $hookCall;
    }

    /**
     * Whether the run outlives its turn: a subagent on the user's own machine that still has a process waiting or running,
     * as the terminal's waiter starts and stops those only while the run is open.
     */
    private function keepsOpen(DriverRun $run): bool
    {
        $pending = Process::query()->pendingInBackground()->startedByTool()->forRun($run->id, $run->actor_id);

        return $run->isTurnOnUserMachine() && $pending->exists();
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
