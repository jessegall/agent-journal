<?php

declare(strict_types=1);

namespace App\Engine\SystemLog\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\SystemLog\Commands\RecordSystemLogEntry\RecordSystemLogEntryCommand;
use App\Engine\SystemLog\Data\RecordSystemLogEntryData;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Log\LogManager;
use Throwable;

/**
 * Writes something the journal logged to the system log, apart from the work that logged it.
 */
final class WriteSystemLogEntry implements ShouldQueue
{
    use Queueable;

    /**
     * The log that still takes what the system log cannot.
     */
    private const string FILE_CHANNEL = 'single';

    /**
     * It is queued at once, so an entry stays when the transaction it was logged in is undone.
     */
    public function __construct(public readonly RecordSystemLogEntryData $data)
    {
        $this->beforeCommit();
    }

    /**
     * Writes the entry. A failure goes to the file alone, as logging it here would only fail again.
     */
    public function handle(CommandBus $commands, LogManager $logs): void
    {
        try {
            $commands->dispatch(new RecordSystemLogEntryCommand($this->data));
        } catch (Throwable $failure) {
            $logs->channel(self::FILE_CHANNEL)->error($failure->getMessage(), ['exception' => $failure]);
        }
    }
}
