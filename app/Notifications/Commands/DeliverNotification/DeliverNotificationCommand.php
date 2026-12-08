<?php

declare(strict_types=1);

namespace App\Notifications\Commands\DeliverNotification;

use App\Actors\ActorReference;
use App\Bus\Attributes\HandledBy;
use App\Notifications\Enums\NotificationSourceType;
use App\Notifications\NotificationCommand;
use App\Support\Data\RecordIdentity;

/**
 * Delivers one occurrence to each recipient once: an occurrence already delivered is left as it is. Only the
 * delivery of a question and the outcome of a run run it.
 *
 * @extends NotificationCommand<null>
 */
#[HandledBy(DeliverNotificationHandler::class)]
final readonly class DeliverNotificationCommand extends NotificationCommand
{
    /**
     * @param  list<ActorReference>  $recipients
     */
    public function __construct(
        public NotificationSourceType $source,
        public RecordIdentity $target,
        public string $occurrenceKey,
        public array $recipients,
    ) {}
}
