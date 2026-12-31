<?php

declare(strict_types=1);

namespace Domain\Code\Http\Menus;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use App\Http\Menus\Attributes\ExtendsMenu;
use App\Http\Menus\Contracts\MenuExtension;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Menus\MenuRequest;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Menus\ChatMenu;
use Override;

/**
 * Adds Code to the menu of a chat: the files its agent works on, in the editor.
 */
#[ExtendsMenu(ChatMenu::KEY)]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class ChatCodeMenuExtension implements MenuExtension
{
    /**
     * The group of the menu that opens the chat in another way.
     */
    private const string GROUP = 'open';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(MenuData $menu, MenuRequest $request): MenuData
    {
        $href = route('code.chat', ['inbox' => $menu->subject]);
        $action = PageActionData::visit(__('code.menu.open'), $href)->withIcon(Icon::Code);

        return $menu->withItemIn(self::GROUP, MenuItemData::fromPageActionData($action));
    }
}
