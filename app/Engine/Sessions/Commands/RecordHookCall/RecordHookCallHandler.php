<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\RecordHookCall;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Data\FileChangeData;
use App\Engine\Drivers\DriverRegistry;
use App\Engine\Drivers\HookCall;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Models\DriverRunHookCall;
use App\Engine\Shell\Dtos\CreateProcess;
use App\Engine\Shell\Models\Process;

#[Handles(RecordHookCallCommand::class)]
final readonly class RecordHookCallHandler extends CommandHandler
{
    public function __construct(private DriverRegistry $drivers) {}

    /**
     * Records the hook call on the driver run, with the files the run's driver says it changed, and gives it back.
     */
    public function handle(RecordHookCallCommand $command, DriverRun $run): DriverRunHookCall
    {
        $hookCall = $run->listen($command->call, $command->response);

        foreach ($hookCall->startedShell($command->call) as $shell) {
            Process::create($run, CreateProcess::of($shell));
        }

        $run->recordFileChanges($this->changesOf($run, $command->call));

        return $hookCall;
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
