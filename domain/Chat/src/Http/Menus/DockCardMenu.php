<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus;

use App\Engine\Options\Option;
use App\Http\Menus\Contracts\ContextMenu;
use App\Http\Menus\Contracts\LazyMenu;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Chat\Data\DockItemData;
use Domain\Chat\Models\DockItem;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * The menu of a docked card: its own controls first, then the menu of its record; none for a card or a record that is
 * gone.
 */
final readonly class DockCardMenu implements ContextMenu, LazyMenu
{
    /**
     * The key.
     */
    public const string KEY = 'chat.dock-card';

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
        return $this->cards->cardOf($request)->map(static fn (array $card): MenuData => self::menuOf(...$card));
    }

    /**
     * The mark of the docked card's menu.
     */
    public static function markOf(string $dockItemId): string
    {
        return self::KEY.'/'.$dockItemId;
    }

    /**
     * The card's controls, then its record's menu with the record's forms.
     */
    private static function menuOf(DockItem $item, Model $record): MenuData
    {
        $recordMenu = RecordMenu::ofRecord($record);

        return MenuData::forSubject(self::KEY, $item->id, [
            self::cardGroupOf($item),
            ...$recordMenu->groups,
        ], $recordMenu->forms);
    }

    /**
     * Pin or Unpin, and Close card.
     */
    private static function cardGroupOf(DockItem $item): MenuGroupData
    {
        $card = DockItemData::ofActions($item);

        return MenuGroupData::items('card', [
            MenuItemData::fromPageActionData($card->pin),
            MenuItemData::fromPageActionData($card->close),
        ]);
    }
}
