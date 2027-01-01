<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Listeners;

use App\Engine\Sessions\Events\HookCalled;
use Domain\Core\Agents\InboxSubject;
use Domain\JournalLinks\Models\GuestLink;
use Illuminate\Container\Attributes\Singleton;

/**
 * Stops showing guests that an agent works, once its turn in their chat is over, also when nothing came of it.
 */
#[Singleton]
final readonly class StopGuestWorkAtTurnEnd
{
    public function handle(HookCalled $event): void
    {
        if (! $event->isStop() || ! $event->changesTurn) {
            return;
        }

        foreach (InboxSubject::inboxIdOf($event->subject) as $inboxId) {
            GuestLink::stopWork($inboxId);
        }
    }
}
