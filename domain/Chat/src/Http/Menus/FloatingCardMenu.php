<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus;

use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use App\Http\Menus\Attributes\ContextMenu;
use App\Http\Menus\Contracts\LazyMenu;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Menus\MenuRequest;
use Domain\Chat\Data\DockItemData;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Policies\ChatPolicy;
use Override;

/**
 * The menu of a floating window's title: Move and Resize, then Open source chat, Dock back and Close card; none for a
 * card or a record that is gone. Close card is left out for a viewer who only reads along in the chat.
 */
#[ContextMenu(self::KEY)]
final readonly class FloatingCardMenu implements LazyMenu
{
    public const string KEY = 'chat.floating-card';

    public function __construct(
        private DockMenuReader $cards,
        private ChatPolicy $policy,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function open(MenuRequest $request): Option
    {
        return $this->cards->cardOf($request)->map(fn (array $card): MenuData => $this->menuOf($request, $card[0]));
    }

    /**
     * Open chat and Close card.
     */
    private function menuOf(MenuRequest $request, DockItem $item): MenuData
    {
        return MenuData::forSubject(self::KEY, $item->id, [$this->chatGroupOf($request, $item)]);
    }

    /**
     * Open source chat and, when the viewer may write in it, Close card.
     */
    private function chatGroupOf(MenuRequest $request, DockItem $item): MenuGroupData
    {
        $chatHref = route('chats.show', $item->inbox_id);
        $openChat = PageActionData::visit(__('chat.floating_card_menu.open_chat'), $chatHref);
        $mayWrite = $this->policy->isWritableTo($request->actor, $item->inbox_id);
        $items = [MenuItemData::fromPageActionData($openChat)];

        foreach (DockItemData::ofActions($item, $mayWrite)->close as $close) {
            $items[] = MenuItemData::fromPageActionData($close);
        }

        return MenuGroupData::items('chat', $items);
    }
}
