<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Http\Screens\Contracts\ChildScreen;
use App\Http\TerminalMenus\Data\MenuKeyData;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\Sections\MenuButtonData;
use App\Http\TerminalMenus\Sections\MenuFieldData;
use App\Http\TerminalMenus\Sections\MenuHeaderData;
use App\Http\TerminalMenus\Sections\MenuKeysData;
use App\Http\TerminalMenus\Sections\MenuListData;
use App\Http\TerminalMenus\Sections\MenuNoticeData;
use App\Http\TerminalMenus\Sections\MenuProgressData;
use App\Http\TerminalMenus\Sections\MenuTabsData;
use App\Http\TerminalMenus\Sections\MenuTextData;
use App\Http\TerminalMenus\TerminalMenu;
use Domain\Projects\Models\Project;
use Domain\Terminals\Dtos\StartMenuTabFrame;
use Override;

/**
 * A tab of the start screen, which any domain adds by naming it among its child screens: a screen of its own, and an
 * item on the start screen that opens it.
 */
abstract class StartMenuTab extends TerminalMenu implements ChildScreen
{
    public function __construct(public readonly StartMenuTabFrame $frame) {}

    /**
     * What the tab's item says on the start screen beside its label, for the folder's project.
     */
    abstract public static function startLine(Project $project): string;

    /**
     * What the tab shows under the bar of tabs.
     *
     * @return list<MenuButtonData|MenuFieldData|MenuHeaderData|MenuKeysData|MenuListData|MenuNoticeData|MenuProgressData|MenuTabsData|MenuTextData>
     */
    abstract protected function tabSections(): array;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return static::label();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        return [
            Menu::header($this->title(), $this->frame->line),
            Menu::tabs('tabs', $this->frame->tabItems, static::key()),
            ...$this->tabSections(),
            Menu::keys(self::tabKeys()),
        ];
    }

    /**
     * The keys of every tab.
     *
     * @return list<MenuKeyData>
     */
    private static function tabKeys(): array
    {
        return [
            MenuKeyData::from(['key' => __('terminals.menus.tab.next_key'), 'label' => __('terminals.menus.tab.next')]),
            MenuKeyData::from([
                'key' => __('terminals.menus.start.enter'),
                'label' => __('terminals.menus.tab.continue'),
            ]),
            MenuKeyData::from([
                'key' => __('terminals.menus.start.escape'),
                'label' => __('terminals.menus.choice.back'),
            ]),
        ];
    }
}
