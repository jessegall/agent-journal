<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications\Commands\OpenNotificationScope;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Notifications\NotificationCommand;
use App\Deprecated\Support\Data\RecordIdentity;

/**
 * Finds the recipient's notification scope of the key, locked, or makes it; only the delivery of a notification runs
 * it.
 *
 * @extends NotificationCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class OpenNotificationScopeCommand extends NotificationCommand
{
    public function __construct(public ActorReference $recipient, public string $key) {}
}
