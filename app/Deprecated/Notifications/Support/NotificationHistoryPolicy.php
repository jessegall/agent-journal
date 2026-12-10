<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications\Support;

use App\Deprecated\Access\Dtos\InboxMemberAuthority;
use App\Deprecated\Actors\Contracts\CurrentActor;

/**
 * Who may read notification history and replay: an acting actor under its own authority; an inbox member sees its
 * head on a visit and never reads history or replay.
 *
 * @deprecated
 */
final readonly class NotificationHistoryPolicy
{
    public function __construct(private CurrentActor $actors) {}

    public function canReadHistory(): bool
    {
        return $this->actors->hasActor() && ! $this->isInboxMember();
    }

    private function isInboxMember(): bool
    {
        return $this->actors->authority() instanceof InboxMemberAuthority;
    }
}
