<?php

declare(strict_types=1);

namespace App\Notifications\Commands\ContinueNotificationRead;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Command;
use App\Bus\Enums\CommandEntry;

/**
 * @extends Command<bool>
 */
#[CommandEntryAttribute(CommandEntry::EngineCleanup)]
final readonly class ContinueNotificationReadCommand extends Command
{
    public function __construct(public string $scopeId) {}
}
