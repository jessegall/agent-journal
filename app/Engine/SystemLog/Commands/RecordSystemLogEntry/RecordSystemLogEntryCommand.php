<?php

declare(strict_types=1);

namespace App\Engine\SystemLog\Commands\RecordSystemLogEntry;

use App\Engine\Bus\Command;
use App\Engine\SystemLog\Data\RecordSystemLogEntryData;
use App\Engine\SystemLog\Resources\SystemLogEntryResource;

/**
 * Writes down something the journal logged.
 *
 * @extends Command<SystemLogEntryResource>
 */
final readonly class RecordSystemLogEntryCommand extends Command
{
    public function __construct(public RecordSystemLogEntryData $data) {}
}
