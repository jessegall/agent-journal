<?php

declare(strict_types=1);

namespace App\Notifications\Commands\MarkTargetNotificationRead;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Inboxes\Policies\InboxPolicy;
use App\Notifications\Dtos\NotificationTarget;
use App\Notifications\NotificationCommand;

/**
 * The acting actor marks read its own receipt that leads to one target, such as report 12, after the target's page
 * showed it; marking it again changes nothing.
 *
 * @extends NotificationCommand<null>
 */
#[Authorize(InboxPolicy::class, AccessType::MarkMessagesRead)]
final readonly class MarkTargetNotificationReadCommand extends NotificationCommand
{
    public function __construct(public NotificationTarget $target) {}
}
