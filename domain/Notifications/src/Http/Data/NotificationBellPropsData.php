<?php

declare(strict_types=1);

namespace Domain\Notifications\Http\Data;

use App\Engine\Data\JournalData;
use App\Http\Attributes\DataResolver;
use App\Http\Data\ListPageItemData;
use Domain\Notifications\Events\NotificationEvent;
use Domain\Notifications\Http\Resolvers\NotificationBellDataResolver;
use Domain\Notifications\Http\Resolvers\RecentNotificationItemsDataResolver;
use Domain\Notifications\Http\Resolvers\UnreadCountResolver;
use Inertia\LiveProp;
use Inertia\OnceProp;
use Inertia\ProvidesInertiaProperties;
use Inertia\RenderContext;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the notification bell receives with every signed-in page: its texts once, and the signed-in actor's unread
 * count, read again whenever a notification changes.
 */
#[TypeScript]
final class NotificationBellPropsData extends JournalData implements ProvidesInertiaProperties
{
    #[DataResolver(NotificationBellDataResolver::class)]
    public OnceProp|NotificationBellData $notificationBell;

    #[DataResolver(UnreadCountResolver::class, reloadSignals: [NotificationEvent::class])]
    public LiveProp|int $unreadNotifications;

    /**
     * @var list<ListPageItemData>
     */
    #[DataCollectionOf(ListPageItemData::class)]
    #[DataResolver(RecentNotificationItemsDataResolver::class, reloadSignals: [NotificationEvent::class])]
    public LiveProp|array $recentNotificationItems;

    /**
     * The props as the page shares them, each property a top-level prop of its own.
     *
     * @param  RenderContext  $context
     * @return array<string, mixed>
     */
    #[Override]
    public function toInertiaProperties(RenderContext $context): array
    {
        return $this->toArray();
    }
}
