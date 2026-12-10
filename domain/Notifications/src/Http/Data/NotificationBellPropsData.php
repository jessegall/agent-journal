<?php

declare(strict_types=1);

namespace Domain\Notifications\Http\Data;

use App\Http\Attributes\DataResolver;
use Domain\Notifications\Events\NotificationEvent;
use Domain\Notifications\Http\Resolvers\NotificationBellDataResolver;
use Domain\Notifications\Http\Resolvers\UnreadCountResolver;
use Inertia\LiveProp;
use Inertia\OnceProp;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the notification bell receives with every signed-in page: its texts once, and the signed-in actor's unread
 * count, read again whenever a notification changes.
 */
#[TypeScript]
final class NotificationBellPropsData extends Data
{
    #[DataResolver(NotificationBellDataResolver::class)]
    public OnceProp|NotificationBellData $notificationBell;

    #[DataResolver(UnreadCountResolver::class, invalidatedBy: [NotificationEvent::class])]
    public LiveProp|int $unreadNotifications;

    /**
     * The props as the page shares them, each a top-level prop of its own.
     *
     * @return array<string, mixed>
     */
    public function props(): array
    {
        return [
            'notificationBell' => $this->notificationBell,
            'unreadNotifications' => $this->unreadNotifications,
        ];
    }
}
