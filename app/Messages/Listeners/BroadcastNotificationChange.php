<?php

declare(strict_types=1);

namespace App\Messages\Listeners;

use App\Bus\Contracts\Events\Listener;
use App\Http\Events\NotificationsInvalidated;
use App\Messages\Events\NotificationsChanged;
use App\Resolvers\Notifications\NotificationScopeResolver;
use App\Support\Resolver\Attributes\Resolver;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Turns a committed change of a scope's receipts into one content-free signal on its user's channel; a scope of an
 * agent has no browser and is told nothing. It receives the fact only after the commit, so a rolled-back change sends
 * nothing.
 */
final readonly class BroadcastNotificationChange implements Listener
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private NotificationScopeResolver $scope,

        // ----------[ Dependencies ]----------

        private Dispatcher $events,

    ) {}

    public function handle(NotificationsChanged $fact): void
    {
        $this->scope->userFor($fact->scopeId)->resolve()->forAll(
            fn (string $userId) => $this->events->dispatch(new NotificationsInvalidated([$userId])),
        );
    }
}
