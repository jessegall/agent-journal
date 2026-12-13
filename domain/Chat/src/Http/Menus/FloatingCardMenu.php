<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus;

use App\Http\Data\PageActionData;
use App\Http\Menus\Contracts\ContextMenu;
use App\Http\Menus\Contracts\LazyMenu;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Menus\MenuRequest;
use Domain\Chat\Data\DockItemData;
use Domain\Chat\Enums\WindowOperation;
use Domain\Chat\Http\Menus\Actions\WindowMenuActionData;
use Domain\Chat\Models\DockItem;
use Override;
use PhpOption\Option;

/**
 * The menu of a floating window's title: Move and Resize, then Open source chat, Dock back and Close card; none for a
 * card of a chat the viewer is not in, or whose record the viewer cannot see.
 */
final readonly class FloatingCardMenu implements ContextMenu, LazyMenu
{
    public const string KEY = 'chat.floating-card';

    public function __construct(private DockMenuReader $cards) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return self::KEY;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function open(MenuRequest $request): Option
    {
        return $this->cards->cardOf($request)->map(static fn (array $card): MenuData => self::menuOf($card[0]));
    }

    /**
     * The window's own group, then the group of its chat.
     */
    private static function menuOf(DockItem $item): MenuData
    {
        return MenuData::forSubject(self::KEY, $item->id, [
            MenuGroupData::items('window', [
                self::operationOf($item, WindowOperation::Move),
                self::operationOf($item, WindowOperation::Resize),
            ]),
            self::chatGroupOf($item),
        ]);
    }

    /**
     * Open source chat, Dock back and Close card.
     */
    private static function chatGroupOf(DockItem $item): MenuGroupData
    {
        $chatHref = route('chats.show', $item->inbox_id);
        $openChat = PageActionData::visit(__('chat.floating_card_menu.open_chat'), $chatHref);
        $close = DockItemData::ofActions($item)->close;

        return MenuGroupData::items('chat', [
            MenuItemData::fromPageActionData($openChat),
            self::operationOf($item, WindowOperation::DockBack),
            MenuItemData::fromPageActionData($close),
        ]);
    }

    /**
     * The item that does the operation to the window in this tab.
     */
    private static function operationOf(DockItem $item, WindowOperation $operation): MenuItemData
    {
        $action = WindowMenuActionData::from(['cardId' => $item->id, 'operation' => $operation]);

        return MenuItemData::action($operation->value, $operation->label(), $action);
    }
}
