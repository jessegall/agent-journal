<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\RecordHookCall;

use App\Engine\Actors\ActorResolver;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Data\FileChangeData;
use App\Engine\Drivers\DriverRegistry;
use App\Engine\Drivers\HookCall;
use App\Engine\Sessions\Data\RecordFileChangesData;
use App\Engine\Sessions\Dto\ObservedHookCall;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Models\DriverRunHookCall;
use App\Engine\Shell\Dto\CreateProcess;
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
     * Records the hook call on the driver run, with the files the run's driver says it changed, and gives it back; a
     * shell command it lets through becomes a process only while the run works and nobody requested it to stop, and a
     * terminal's program that ends its session ends the run.
     */
    public function handle(RecordHookCallCommand $command, DriverRun $run): DriverRunHookCall
    {
        $hookCall = $run->listen($this->observedCallOf($command));
        $shells = $hookCall->startedShell($command->call)->filter($run->isActive(...));

        foreach ($shells as $shell) {
            Process::create($this->actors->actorOf($run->actor_id), $run, CreateProcess::of($hookCall->id, $shell));
        }

        $run->recordFileChanges(RecordFileChangesData::from(['changes' => $this->changesOf($run, $command->call)]));

        if ($run->isEndedBy($command->call)) {
            $run->end();
        }

        return $hookCall;
    }

    /**
     * The hook call with the answer it got, and whether its tool may hold a secret.
     */
    private function observedCallOf(RecordHookCallCommand $command): ObservedHookCall
    {
        return ObservedHookCall::from([
            'call' => $command->call,
            'response' => $command->response,
            'isSensitive' => $this->sensitiveTools->isSensitive($command->call),
        ]);
    }

    /**
     * The files the hook call changed, as the file watcher of the run's driver reads them.
     *
     * @param  DriverRun  $run
     * @param  HookCall  $call
     * @return list<FileChangeData>
     */
    private function changesOf(DriverRun $run, HookCall $call): array
    {
        return $this->drivers->fileWatcherFor($run->driver)->changesOf($call);
    }
}
