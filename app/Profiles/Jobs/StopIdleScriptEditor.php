<?php

declare(strict_types=1);

namespace App\Profiles\Jobs;

use App\Bus\Contracts\JournalCommands;
use App\Bus\Enums\CommandEntry;
use App\Profiles\Commands\StopIdleScriptEditor\StopIdleScriptEditorCommand;
use App\Profiles\Models\ScriptEditorBinding;
use App\Support\Time\Contracts\ServerClock;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;

final class StopIdleScriptEditor implements ShouldQueueAfterCommit
{
    use Queueable;

    public function __construct(public readonly string $binding, public readonly int $generation) {}

    public function handle(JournalCommands $journal): void
    {
        $journal->runAsJournal(
            CommandEntry::DriverWorker,
            'idle script editor',
            new StopIdleScriptEditorCommand($this->binding, $this->generation),
        );
    }

    public static function recoverMissed(ServerClock $clock, Dispatcher $jobs): void
    {
        foreach (ScriptEditorBinding::findDueBefore($clock->now()) as $binding) {
            $jobs->dispatch(new self($binding->id, $binding->generation));
        }
    }
}
