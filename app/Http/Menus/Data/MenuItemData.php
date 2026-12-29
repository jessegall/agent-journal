<?php

declare(strict_types=1);

namespace App\Http\Menus\Data;

use App\Engine\Data\ExtensionIcon;
use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use App\Http\Menus\Actions\MenuActionData;
use App\Http\Menus\Actions\PageMenuActionData;
use App\Http\Menus\Enums\MenuItemDisplay;
use Closure;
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
     * @param  Option<Icon|ExtensionIcon>  $icon
     * @param  Option<MenuActionData>  $action
     * @param  list<MenuItemData>  $items
     * @param  Option<string>  $disabledReason
     * @param  bool  $dangerous
     * @param  Option<string>  $shortcut
     * @param  Option<MenuItemDisplay>  $display
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly Option $icon,
        public readonly Option $action,
        #[DataCollectionOf(MenuItemData::class)]
        public readonly array $items = [],
        public readonly Option $disabledReason = new None(),
        public readonly bool $dangerous = false,
        public readonly Option $shortcut = new None(),
        public readonly Option $display = new None(),
    ) {}

    /**
     * An item that runs one action.
     *
     * @param  string  $key
     * @param  string  $label
     * @param  MenuActionData  $action
     * @param  Option<Icon|ExtensionIcon>|Icon|ExtensionIcon  $icon
     * @return self
     */
    public static function action(
        string $key,
        string $label,
        MenuActionData $action,
        Option|Icon|ExtensionIcon $icon = new None(),
    ): self {
        return new self($key, $label, Option::ensure($icon), new Some($action));
    }

    /**
     * An item that opens a submenu of items.
     *
     * @param  string  $key
     * @param  string  $label
     * @param  list<MenuItemData>  $items
     * @param  Option<Icon|ExtensionIcon>|Icon|ExtensionIcon  $icon
     * @return self
     */
    public static function options(
        string $key,
        string $label,
        array $items,
        Option|Icon|ExtensionIcon $icon = new None(),
    ): self {
        return new self($key, $label, Option::ensure($icon), new None(), $items);
    }

    /**
     * The item of one of the page's actions, its options as a submenu.
     */
    public static function fromPageActionData(PageActionData $page): self
    {
        $collected = self::collect($page->options);
        $items = array_values($collected);

        return new self(
            $page->key->getOrElse($page->label),
            $page->label,
            $page->icon,
            self::actionOf($page, $items),
            $items,
            $page->disabledReason,
            $page->isDangerous,
        );
    }

    /**
     * The item when its action is offered, its submenu with only the items that are; none for a submenu left empty.
     *
     * @param  Closure(PageActionData): bool  $isOffered
     * @return Option<self>
     */
    public function offering(Closure $isOffered): Option
    {
        if ($this->items === []) {
            return Option::when($this->isOfferedItself($isOffered), $this);
        }

        $items = self::offeredOf($this->items, $isOffered);

        return Option::when($items !== [], fn (): self => clone ($this, ['items' => $items]));
    }

    /**
     * Whether what the item does is offered; one that does nothing on the server is.
     *
     * @param  Closure(PageActionData): bool  $isOffered
     * @return bool
     */
    private function isOfferedItself(Closure $isOffered): bool
    {
        foreach ($this->action as $action) {
            return ! $action instanceof PageMenuActionData || $isOffered($action->page);
        }

        return true;
    }

    /**
     * The items that are offered.
     *
     * @param  list<self>  $items
     * @param  Closure(PageActionData): bool  $isOffered
     * @return list<self>
     */
    public static function offeredOf(array $items, Closure $isOffered): array
    {
        $offered = [];

        foreach ($items as $item) {
            array_push($offered, ...$item->offering($isOffered));
        }

        return $offered;
    }

    /**
     * The item marked as one that deletes, stops or loses something.
     */
    public function asDangerous(): self
    {
        return clone ($this, ['dangerous' => true]);
    }

    /**
     * The item that cannot be chosen now, with why.
     */
    public function withDisabledReason(string $reason): self
    {
        return clone ($this, ['disabledReason' => new Some($reason)]);
    }

    /**
     * The item with the keys that choose it.
     */
    public function withShortcut(string $keys): self
    {
        return clone ($this, ['shortcut' => new Some($keys)]);
    }

    /**
     * The item, shown only while what the menu is open on is collapsed.
     */
    public function whenCollapsed(): self
    {
        return clone ($this, ['display' => new Some(MenuItemDisplay::Collapsed)]);
    }

    /**
     * The item, shown only while what the menu is open on is expanded.
     */
    public function whenExpanded(): self
    {
        return clone ($this, ['display' => new Some(MenuItemDisplay::Expanded)]);
    }

    /**
     * The item, shown only in a window wider than a phone.
     */
    public function whenWindowIsWide(): self
    {
        return clone ($this, ['display' => new Some(MenuItemDisplay::WideWindow)]);
    }

    /**
     * The action of an item of the page's action; none for one that opens a submenu.
     *
     * @param  PageActionData  $page
     * @param  list<MenuItemData>  $items
     * @return Option<PageMenuActionData>
     */
    private static function actionOf(PageActionData $page, array $items): Option
    {
        if ($items !== []) {
            return new None();
        }

        return new Some(PageMenuActionData::from(['page' => $page]));
    }
}
