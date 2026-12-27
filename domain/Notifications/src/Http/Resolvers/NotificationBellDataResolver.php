<?php

declare(strict_types=1);

namespace Domain\Notifications\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Notifications\Http\Data\NotificationBellData;
use Illuminate\Routing\UrlGenerator;
use Override;

/**
 * The bell's texts and the address of the notifications page.
 *
 * @implements PageResolver<NotificationBellData>
 */
final readonly class NotificationBellDataResolver implements PageResolver
{
    public function __construct(private UrlGenerator $urls) {}

    /**
     * The bell's label, the word after its count, its link and the texts of its list.
     */
    #[Override]
    public function resolve(): NotificationBellData
    {
        $href = $this->urls->route('notifications.index', absolute: false);

        return NotificationBellData::from([
            'label' => __('notifications.bell.label'),
            'unreadLabel' => __('notifications.bell.unread_label'),
            'href' => $href,
            'seeAllLabel' => __('notifications.bell.see_all_label'),
            'emptyLabel' => __('notifications.bell.empty_label'),
        ]);
    }
}
