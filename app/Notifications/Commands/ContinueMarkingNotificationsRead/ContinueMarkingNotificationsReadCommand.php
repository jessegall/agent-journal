<?php

declare(strict_types=1);

namespace App\Notifications\Commands\ContinueMarkingNotificationsRead;

use App\Bus\Attributes\HandledBy;
use App\Notifications\NotificationCommand;

/**
 * @extends NotificationCommand<bool>
 */
#[HandledBy(ContinueMarkingNotificationsReadHandler::class)]
final readonly class ContinueMarkingNotificationsReadCommand extends NotificationCommand
{
    public function __construct(public string $scopeId) {}
}
