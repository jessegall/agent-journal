<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\RecordHookCall;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Contracts\FileWatcher;
use App\Engine\Drivers\Data\FileChangeData;
use App\Engine\Drivers\DriverRegistry;
use App\Engine\Drivers\HookCall;
use App\Engine\Sessions\Models\DriverRun;

#[Handles(RecordHookCallCommand::class)]
final readonly class RecordHookCallHandler extends CommandHandler
{
    public function __construct(private DriverRegistry $drivers) {}

    /**
     * Records the hook call on the driver run, with the files the run's driver says it changed.
     */
    public function handle(DriverRun $run, RecordHookCallCommand $command): void
    {
        $run->listen($command->call);
        $run->recordFileChanges($this->changesOf($run, $command->call));
    }

    /**
     * The files the hook call changed, as the file watcher of the run's driver reads them; none without a watcher.
     *
     * @return list<FileChangeData>
     */
    private function changesOf(DriverRun $run, HookCall $call): array
    {
        $watcher = $this->drivers->fileWatcherFor($run->driver);

        return $watcher->map(static fn (FileWatcher $found): array => $found->changesOf($call))->getOrElse([]);
    }
}
