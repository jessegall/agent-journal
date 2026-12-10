<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications\Commands\DeliverNotification;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Notifications\Enums\NotificationSourceType;
use App\Deprecated\Notifications\NotificationCommand;
use App\Deprecated\Support\Data\RecordIdentity;

/**
 * Delivers one occurrence to each recipient once: an occurrence already delivered is left as it is. Only the
 * delivery of a question and the outcome of a run run it.
 *
 * @extends NotificationCommand<null>
 *
 * @deprecated
 */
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
