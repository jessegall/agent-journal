<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Listeners;

use App\Engine\Sessions\Events\HookCalled;
use Domain\Core\Agents\InboxSubject;
use Domain\JournalLinks\Models\GuestLink;
use Domain\JournalLinks\Support\GuestChatCache;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Container\Attributes\Singleton;

/**
 * Stops showing guests that an agent works, once its turn in their chat is over, also when nothing came of it.
 */
#[Singleton]
#[Scoped]
final readonly class StopGuestWorkAtTurnEnd
{
    public function __construct(private GuestChatCache $guests) {}

    public function handle(HookCalled $event): void
    {
        if (! $event->isStop() || ! $event->changesTurn) {
            return;
        }

        // A chat without a guest link shows nobody anything, so nothing is written for it.
        foreach (InboxSubject::inboxIdOf($event->subject)->filter($this->guests->hasGuestLink(...)) as $inboxId) {
            GuestLink::stopWork($inboxId);
        }
    }
}
