<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus;

use App\Http\Menus\Contracts\ContextMenu;
use App\Http\Menus\Contracts\LazyMenu;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Chat\Data\DockItemData;
use Domain\Chat\Enums\WindowOperation;
use Domain\Chat\Http\Menus\Actions\WindowMenuActionData;
use Domain\Chat\Models\DockItem;
use Illuminate\Database\Eloquent\Model;
use Override;
use PhpOption\Option;

/**
 * The menu of a docked card: its own controls first, then the menu of its record; none for a card of a chat the viewer
 * is not in, or whose record the viewer cannot see.
 */
final readonly class DockCardMenu implements ContextMenu, LazyMenu
{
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
     * Fold or Expand, Pin or Unpin, Undock and Dock back, Move and Resize, and Close card.
     */
    private static function cardGroupOf(DockItem $item): MenuGroupData
    {
        $card = DockItemData::ofActions($item);

        return MenuGroupData::items('card', [
            self::operationOf($item, WindowOperation::Fold)->whenExpanded(),
            self::operationOf($item, WindowOperation::Expand)->whenCollapsed(),
            MenuItemData::fromPageActionData($card->pin),
            self::operationOf($item, WindowOperation::Undock),
            self::operationOf($item, WindowOperation::DockBack),
            self::operationOf($item, WindowOperation::Move),
            self::operationOf($item, WindowOperation::Resize),
            MenuItemData::fromPageActionData($card->close),
        ]);
    }

    /**
     * The item that does the operation to the card in this tab.
     */
    private static function operationOf(DockItem $item, WindowOperation $operation): MenuItemData
    {
        $action = WindowMenuActionData::from(['cardId' => $item->id, 'operation' => $operation]);

        return MenuItemData::action($operation->value, $operation->label(), $action);
    }
}
