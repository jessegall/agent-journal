<?php

declare(strict_types=1);

namespace App\Engine\SystemLog\Commands\RecordSystemLogEntry;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\SystemLog\Data\RecordSystemLogEntryData;
use App\Engine\SystemLog\Models\SystemLogEntry;
use Illuminate\Container\Attributes\Config;

#[Handles(RecordSystemLogEntryCommand::class)]
final readonly class RecordSystemLogEntryHandler extends CommandHandler
{
    public function __construct(
        #[Config('journal.system_log.entries_limit')]
        private int $entriesLimit,
    ) {}

    /**
     * Writes the entry down and keeps only the newest ones.
     */
    public function handle(RecordSystemLogEntryData $data): SystemLogEntry
    {
        $entry = SystemLogEntry::createOrRepeat($data);

        SystemLogEntry::deleteBeyondNewest($this->entriesLimit);

        return $entry;
    }
}
