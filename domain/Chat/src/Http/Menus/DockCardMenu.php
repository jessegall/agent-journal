<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus;

use App\Engine\Domains\Contracts\AddressedRecord;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use App\Http\Menus\Attributes\ContextMenu;
use App\Http\Menus\Contracts\LazyMenu;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Chat\Data\DockItemData;
use Domain\Chat\Dto\DockItemActionPair;
use Domain\Chat\Http\Menus\Actions\ShowInWindowMenuActionData;
use Domain\Chat\Http\Resolvers\DockItemCardReader;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Policies\ChatPolicy;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * The menu of a docked card: opening its record, keeping it in the dock and showing it in a window, then Close card, then
 * the menu of its record; none for a card or a record that is gone. Keeping and closing are left out for a viewer who
 * only reads along in the chat.
 */
#[ContextMenu(self::KEY)]
final readonly class DockCardMenu implements LazyMenu
{
    public const string KEY = 'chat.dock-card';

    public function __construct(
        private DockMenuReader $cards,
        private DockItemCardReader $itemCards,
        private ChatPolicy $policy,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function open(MenuRequest $request): Option
    {
        return $this->cards->cardOf($request)->map(fn (array $card): MenuData => $this->menuOf($request, ...$card));
    }

    /**
     * The card's controls, then its record's menu with the record's forms.
     */
    private function menuOf(MenuRequest $request, DockItem $item, Model $record): MenuData
    {
        $recordMenu = RecordMenu::ofRecord($record);
        $mayWrite = $this->policy->isWritableTo($request->actor, $item->inbox_id);
        $actions = DockItemData::ofActions($item, $mayWrite);

        return MenuData::forSubject(self::KEY, $item->id, [
            $this->cardGroupOf($item, $record, $actions),
            ...self::closeGroupsOf($actions),
            ...$recordMenu->groups,
        ], $recordMenu->forms);
    }

    /**
     * Open, for a card that shows its record, then keeping it or not and showing it in a window.
     */
    private function cardGroupOf(DockItem $item, Model $record, DockItemActionPair $actions): MenuGroupData
    {
        $items = $this->openItemsOf($item, $record);

        foreach ($actions->pin as $pin) {
            $items[] = MenuItemData::fromPageActionData($pin->withIcon(Icon::Pin));
        }

        $window = ShowInWindowMenuActionData::from();

        $items[] = MenuItemData::action('window', __('chat.dock.window_label'), $window, Icon::OpenOutside);

        return MenuGroupData::items('card', $items);
    }

    /**
     * The item that goes to where the card opens its record, named by the record where it can be.
     *
     * @param  DockItem  $item
     * @param  Model  $record
     * @return list<MenuItemData>
     */
    private function openItemsOf(DockItem $item, Model $record): array
    {
        if ($record instanceof AddressedRecord) {
            $label = $record->openLabel();
        } else {
            $label = __('core.frontend.words.open');
        }

        $items = [];

        foreach ($this->itemCards->itemsOf([$item]) as $shown) {
            $open = PageActionData::visit($label, $shown->card->href)->withIcon(Icon::Continue);

            $items[] = MenuItemData::fromPageActionData($open);
        }

        return $items;
    }

    /**
     * Close card, when the viewer may close it; none otherwise.
     *
     * @param  DockItemActionPair  $actions
     * @return list<MenuGroupData>
     */
    private static function closeGroupsOf(DockItemActionPair $actions): array
    {
        $groups = [];

        foreach ($actions->close as $close) {
            $groups[] = MenuGroupData::items('close', [MenuItemData::fromPageActionData($close)]);
        }

        return $groups;
    }
}
