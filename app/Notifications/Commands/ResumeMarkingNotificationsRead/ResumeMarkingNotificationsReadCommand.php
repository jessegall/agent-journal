<?php

declare(strict_types=1);

namespace App\Notifications\Commands\ResumeMarkingNotificationsRead;

use App\Bus\Attributes\HandledBy;
use App\Notifications\NotificationCommand;

/**
 * Queues the next batch of every Mark all that waits, so one an interrupted run left behind goes on. Only the
 * scheduler runs it, every minute.
 *
 * @extends NotificationCommand<null>
 */
#[HandledBy(ResumeMarkingNotificationsReadHandler::class)]
final readonly class ResumeMarkingNotificationsReadCommand extends NotificationCommand {}
