<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Menus\Attributes\ExtendsMenu;
use App\Http\Menus\Contracts\MenuExtension;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\PageMenu;
use Domain\Chat\Http\Menus\Actions\OpenChatMenuActionData;
use Override;

/**
 * Adds Open chat under the search of every page's menu.
 */
#[ExtendsMenu(PageMenu::KEY)]
final readonly class OpenChatMenuExtension implements MenuExtension
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(MenuData $menu, MenuRequest $request): MenuData
    {
        return $menu->withItemIn(
            PageMenu::SEARCH,
            self::itemFor()->withShortcut(__('chat.frontend.open_chat.shortcut')),
        );
    }

    /**
     * The item that opens one chat over the page.
     */
    public static function itemOf(string $chatId): MenuItemData
    {
        return self::itemFor(new Some($chatId));
    }

    /**
     * The item that takes a chat off its own page and opens it over the others.
     */
    public static function undockItemOf(string $chatId): MenuItemData
    {
        $action = OpenChatMenuActionData::from(['chat' => $chatId]);

        return MenuItemData::action('undock', __('chat.frontend.open_chat.undock'), $action, Icon::Float)
            ->whenWindowIsWide();
    }

    /**
     * The item that opens the chat, or the list to choose one from.
     *
     * @param  Option<string>  $chatId
     * @return MenuItemData
     */
    private static function itemFor(Option $chatId = new None()): MenuItemData
    {
        $action = OpenChatMenuActionData::from(['chat' => $chatId]);

        return MenuItemData::action('open-chat', __('chat.frontend.open_chat.label'), $action, Icon::Float);
    }
}
