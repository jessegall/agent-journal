<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Http\Menus\Data\MenuGroupData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The actions of a page's header: its primary action, the ones beside it and those in its menu.
 */
#[TypeScript]
final class PageActionSetData extends JournalData
{
    /**
     * @param  PageActionData|Optional  $primary
     * @param  list<PageActionData>  $secondary
     * @param  PageMenuData|Optional  $menu
     */
    public function __construct(
        public readonly PageActionData|Optional $primary,
        #[DataCollectionOf(PageActionData::class)]
        public readonly array $secondary,
        public readonly PageMenuData|Optional $menu,
    ) {}

    /**
     * A header with no actions.
     */
    public static function none(): self
    {
        return new self(Optional::create(), [], Optional::create());
    }

    /**
     * A primary action alone.
     */
    public static function withPrimary(PageActionData $primary): self
    {
        return self::withOptions($primary, []);
    }

    /**
     * A primary action with the options behind its caret, and no menu.
     *
     * @param  PageActionData  $primary
     * @param  list<PageActionData>  $options
     * @return self
     */
    public static function withOptions(PageActionData $primary, array $options): self
    {
        return new self($primary, $options, Optional::create());
    }

    /**
     * A primary action with the actions of the menu behind the ellipsis.
     *
     * @param  PageActionData  $primary
     * @param  list<PageActionData>  $menuActions
     * @return self
     */
    public static function withMenu(PageActionData $primary, array $menuActions): self
    {
        $menu = PageMenuData::from([
            'label' => __('core.page_action.menu_label'),
            'actions' => $menuActions,
        ]);

        return new self($primary, [], $menu);
    }

    /**
     * Actions that stand only in the page's menu, as the page adds nothing itself.
     *
     * @param  list<PageActionData>  $actions
     * @return self
     */
    public static function onlyMenu(array $actions): self
    {
        return new self(Optional::create(), $actions, Optional::create());
    }

    /**
     * The actions as groups of a menu: the primary one with its options, the ones beside it, and those of the menu.
     *
     * @return list<MenuGroupData>
     */
    public function menuGroups(): array
    {
        return [
            MenuGroupData::ofActions(MenuGroupData::LEADING, $this->primaryActions()),
            MenuGroupData::ofActions('secondary', $this->secondary),
            MenuGroupData::ofActions('menu', $this->menuActions()),
        ];
    }

    /**
     * The primary action and the options behind its caret; none without a primary action.
     *
     * @return list<PageActionData>
     */
    private function primaryActions(): array
    {
        if ($this->primary instanceof Optional) {
            return [];
        }

        return [$this->primary, ...$this->primary->options];
    }

    /**
     * The actions of the menu behind the ellipsis; none without a menu.
     *
     * @return list<PageActionData>
     */
    private function menuActions(): array
    {
        if ($this->menu instanceof PageMenuData) {
            return $this->menu->actions;
        }

        return [];
    }
}
