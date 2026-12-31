<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Menus;

use App\Http\Menus\Actions\CopyTextMenuActionData;
use App\Http\Menus\Attributes\ExtendsMenu;
use App\Http\Menus\Contracts\MenuExtension;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Menus\MenuRequest;
use Domain\Chat\Http\Menus\ChatMenu;
use Domain\Terminals\Models\TerminalChat;
use Override;

/**
 * Offers the command that takes over in a terminal the chat whose agent goes on without one.
 */
#[ExtendsMenu(ChatMenu::KEY)]
final readonly class CopyTerminalCommandChatMenuExtension implements MenuExtension
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(MenuData $menu, MenuRequest $request): MenuData
    {
        if (! TerminalChat::query()->inInbox($request->subject)->runningWithoutTerminal()->exists()) {
            return $menu;
        }

        $command = __('terminals.chat_notice.command', ['chat' => $request->subject]);
        $action = CopyTextMenuActionData::from(['text' => $command]);
        $item = MenuItemData::action('copy-terminal-command', __('terminals.chat_notice.copy_command'), $action);

        return $menu->withGroup(MenuGroupData::items('terminal-command', [$item]));
    }
}
