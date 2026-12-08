<?php

declare(strict_types=1);

namespace App\Notifications\Commands\ContinueMarkingNotificationsRead;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;
use App\Notifications\NotificationCommand;

/**
 * @extends NotificationCommand<bool>
 */
#[HandledBy(ContinueMarkingNotificationsReadHandler::class)]
#[CommandEntryAttribute(CommandEntry::EngineCleanup, 'continue marking notifications read')]
final readonly class ContinueMarkingNotificationsReadCommand extends NotificationCommand
{
    public function __construct(public string $scopeId) {}
}
