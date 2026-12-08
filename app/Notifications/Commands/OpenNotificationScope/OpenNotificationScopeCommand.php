<?php

declare(strict_types=1);

namespace App\Notifications\Commands\OpenNotificationScope;

use App\Actors\ActorReference;
use App\Bus\Attributes\HandledBy;
use App\Notifications\NotificationCommand;
use App\Support\Data\RecordIdentity;

/**
 * Finds the recipient's notification scope of the key, locked, or makes it; only the delivery of a notification runs
 * it.
 *
 * @extends NotificationCommand<RecordIdentity>
 */
#[HandledBy(OpenNotificationScopeHandler::class)]
final readonly class OpenNotificationScopeCommand extends NotificationCommand
{
    public function __construct(public ActorReference $recipient, public string $key) {}
}
