<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Extensions;

use App\Enums\Icon;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Spotlight\Contracts\SpotlightSource;
use App\Http\Spotlight\Data\SpotlightItemData;
use Domain\Chat\Http\Menus\Actions\NewChatMenuActionData;
use Override;

/**
 * New chat in the Spotlight.
 */
final readonly class NewChatSpotlight implements SpotlightSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function items(): array
    {
        $action = NewChatMenuActionData::from(['href' => route('chats.new', absolute: false)]);
        $item = MenuItemData::action('new-chat', __('chat.actions.label'), $action, Icon::Add);

        return [SpotlightItemData::making($item)];
    }
}
