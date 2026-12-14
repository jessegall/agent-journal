<?php

declare(strict_types=1);

namespace App\Http\Menus\Data;

use App\Engine\Data\JournalData;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use App\Http\Menus\Actions\MenuActionData;
use App\Http\Menus\Actions\PageMenuActionData;
use App\Http\Menus\Enums\MenuItemDisplay;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One item of a menu: its label and icon, what it does or the items of its submenu, and why it cannot be chosen now.
 */
#[TypeScript]
final class MenuItemData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $label
     * @param  Icon|null  $icon
     * @param  MenuActionData|null  $action
     * @param  list<MenuItemData>  $items
     * @param  string|null  $disabledReason
     * @param  bool  $dangerous
     * @param  string|null  $shortcut
     * @param  MenuItemDisplay|null  $display
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly Icon|null $icon,
        public readonly MenuActionData|null $action,
        #[DataCollectionOf(MenuItemData::class)]
        public readonly array $items = [],
        public readonly string|null $disabledReason = null,
        public readonly bool $dangerous = false,
        public readonly string|null $shortcut = null,
        public readonly MenuItemDisplay|null $display = null,
    ) {}

    /**
     * An item that runs one action.
     */
    public static function action(string $key, string $label, MenuActionData $action, Icon|null $icon = null): self
    {
        return new self($key, $label, $icon, $action);
    }

    /**
     * An item that opens a submenu of items.
     *
     * @param  string  $key
     * @param  string  $label
     * @param  list<MenuItemData>  $items
     * @param  Icon|null  $icon
     * @return self
     */
    public static function options(string $key, string $label, array $items, Icon|null $icon = null): self
    {
        return new self($key, $label, $icon, null, $items);
    }

    /**
     * The item of one of the page's actions, its options as a submenu.
     */
    public static function fromPageActionData(PageActionData $page): self
    {
        $collected = self::collect($page->options);
        $items = array_values($collected);
        $action = self::actionOf($page, $items);

        return new self(
            (string) $page->key,
            $page->label,
            $page->icon,
            $action,
            $items,
            $page->disabledReason,
            $page->isDangerous,
        );
    }

    /**
     * The item that cannot be chosen now, with why.
     */
    public function withDisabledReason(string $reason): self
    {
        return clone ($this, ['disabledReason' => $reason]);
    }

    /**
     * The item marked as one that cannot be undone.
     */
    public function withDanger(): self
    {
        return clone ($this, ['dangerous' => true]);
    }

    /**
     * The item with the keys that choose it.
     */
    public function withShortcut(string $keys): self
    {
        return clone ($this, ['shortcut' => $keys]);
    }

    /**
     * The item, shown only while what the menu is open on is collapsed.
     */
    public function whenCollapsed(): self
    {
        return clone ($this, ['display' => MenuItemDisplay::Collapsed]);
    }

    /**
     * The item, shown only while what the menu is open on is expanded.
     */
    public function whenExpanded(): self
    {
        return clone ($this, ['display' => MenuItemDisplay::Expanded]);
    }

    /**
     * The action of an item of the page's action; none for one that opens a submenu.
     *
     * @param  PageActionData  $page
     * @param  list<MenuItemData>  $items
     * @return PageMenuActionData|null
     */
    private static function actionOf(PageActionData $page, array $items): PageMenuActionData|null
    {
        if ($items !== []) {
            return null;
        }

        return PageMenuActionData::from(['page' => $page]);
    }
}
