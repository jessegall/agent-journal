<?php

declare(strict_types=1);

namespace App\Messages\Listeners;

use App\Bus\Contracts\Events\Listener;
use App\Http\Enums\PageData;
use App\Http\Events\LiveValueInvalidated;
use App\Messages\Events\NotificationsChanged;
use App\Notifications\Models\NotificationScope;
use App\Resolvers\Notifications\NotificationScopeResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use Generator;
use PhpOption\Option;

/**
 * Turns a committed change of a scope's receipts into one content-free signal on its user's channel, under the event
 * the notification head is read again on; a scope of an agent has no browser and is told nothing. It receives the fact
 * only after the commit, so a rolled-back change sends nothing.
 */
final readonly class BroadcastNotificationChange implements Listener
{
    /**
     * @param  NotificationScopeResolver<Option<NotificationScope>>  $scope
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Bind, Scoped(NotificationScopeResolver::OF_USERS)]
        private NotificationScopeResolver $scope,

    ) {}

    /**
     * @return Generator<int, LiveValueInvalidated, mixed, void>
     */
    public function handle(NotificationsChanged $fact): Generator
    {
        $scope = $this->scope->resolve();

        if ($scope->isDefined()) {
            yield new LiveValueInvalidated(PageData::Notifications->eventName(), [$scope->get()->recipient_id]);
        }
    }
}
