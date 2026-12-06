<?php

declare(strict_types=1);

namespace App\Notifications\Commands\ContinueNotificationRead;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Enums\CommandEntry;
use App\Notifications\NotificationCommand;

/**
 * @extends NotificationCommand<bool>
 */
#[CommandEntryAttribute(CommandEntry::EngineCleanup)]
final readonly class ContinueNotificationReadCommand extends NotificationCommand
{
    public function __construct(public string $scopeId) {}
}
