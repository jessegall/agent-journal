<?php

declare(strict_types=1);

namespace Domain\Notifications\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Notifications\Http\Data\NotificationBellData;
use Illuminate\Routing\UrlGenerator;

/**
 * The bell's texts and the address of the notifications page.
 *
 * @implements PageResolver<NotificationBellData>
 */
final readonly class NotificationBellDataResolver implements PageResolver
{
    public function __construct(private UrlGenerator $urls) {}

    /**
     * The bell's label, the word after its count and its link.
     */
    public function resolve(): NotificationBellData
    {
        $href = $this->urls->route('notifications.index', absolute: false);

        return new NotificationBellData('Notifications', 'unread', $href);
    }
}
