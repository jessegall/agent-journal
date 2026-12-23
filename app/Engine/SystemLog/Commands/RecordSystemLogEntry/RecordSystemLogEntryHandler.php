<?php

declare(strict_types=1);

namespace App\Engine\SystemLog\Commands\RecordSystemLogEntry;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\SystemLog\Data\RecordSystemLogEntryData;
use App\Engine\SystemLog\Models\SystemLogEntry;

#[Handles(RecordSystemLogEntryCommand::class)]
final readonly class RecordSystemLogEntryHandler extends CommandHandler
{
    /**
     * Writes the entry down.
     */
    public function handle(RecordSystemLogEntryData $data): SystemLogEntry
    {
        return SystemLogEntry::createOrRepeat($data);
    }
}
