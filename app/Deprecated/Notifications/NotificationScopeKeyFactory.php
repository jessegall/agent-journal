<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications;

use App\Deprecated\Actors\ActorReference;

/**
 * The one place that turns an actor into the key of its notification scope; every reader and writer of
 * notifications asks here. The web app holds one journal, so every actor's key is that journal's.
 *
 * @deprecated
 */
final readonly class NotificationScopeKeyFactory
{
    public const string JOURNAL = 'journal';

    public function keyFor(ActorReference $actor): string
    {
        return self::JOURNAL;
    }
}
