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
use Domain\Chat\Http\Menus\Actions\ShowInWindowMenuActionData;
use Domain\Chat\Http\Resolvers\DockItemCardReader;
use Domain\Chat\Models\DockItem;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * The menu of a docked card: opening its record, keeping it in the dock and showing it in a window, then Close card, then
 * the menu of its record; none for a card or a record that is gone.
 */
#[ContextMenu(self::KEY)]
final readonly class DockCardMenu implements LazyMenu
{
    public const string KEY = 'chat.dock-card';

    public function __construct(
        private DockMenuReader $cards,
        private DockItemCardReader $itemCards,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function open(MenuRequest $request): Option
    {
        return $this->cards->cardOf($request)->map(fn (array $card): MenuData => $this->menuOf(...$card));
    }

    /**
     * The card's controls, then its record's menu with the record's forms.
     */
    private function menuOf(DockItem $item, Model $record): MenuData
    {
        $recordMenu = RecordMenu::ofRecord($record);

        return MenuData::forSubject(self::KEY, $item->id, [
            $this->cardGroupOf($item, $record),
            self::closeGroupOf($item),
            ...$recordMenu->groups,
        ], $recordMenu->forms);
    }

    /**
     * Open, for a card that shows its record, then keeping it or not and showing it in a window.
     */
    private function cardGroupOf(DockItem $item, Model $record): MenuGroupData
    {
        $items = $this->openItemsOf($item, $record);
        $pin = DockItemData::ofActions($item)->pin->withIcon(Icon::Pin);
        $window = ShowInWindowMenuActionData::from();

        $items[] = MenuItemData::fromPageActionData($pin);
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
     * Close card.
     */
    private static function closeGroupOf(DockItem $item): MenuGroupData
    {
        return MenuGroupData::items('close', [MenuItemData::fromPageActionData(DockItemData::ofActions($item)->close)]);
    }
}
