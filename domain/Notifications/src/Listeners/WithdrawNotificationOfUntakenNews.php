<?php

declare(strict_types=1);

namespace Domain\Notifications\Listeners;

use Domain\Core\Agents\Events\AgentNewsTakenAgain;
use Domain\Notifications\Support\UntakenNewsNotices;

/**
 * Deletes the notification of an agent that takes its news again.
 */
final readonly class WithdrawNotificationOfUntakenNews
{
    public function __construct(private UntakenNewsNotices $notices) {}

    public function handle(AgentNewsTakenAgain $taken): void
    {
        foreach ($taken->ownerActorId as $ownerId) {
            $this->notices->withdraw($ownerId, $taken->actorId);
        }
    }
}
