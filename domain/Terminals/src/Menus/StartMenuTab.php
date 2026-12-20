<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Contracts\MenuSection;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Terminals\Dto\StartMenuTabFrame;
use Domain\Terminals\Http\Middleware\LinkedFolderThrottleMiddleware;
use Domain\Terminals\Http\Middleware\UndrawableScreenMiddleware;
use Override;

/**
 * A tab of the start screen, which any domain adds by naming it among its child screens: a screen of its own, and an
 * item on the start screen that opens it.
 */
abstract class StartMenuTab extends TerminalMenu
{
    /**
     * What every route that answers a tab passes: the folder's count of screens read, the sections its terminal draws, and
     * no cache, as a tab shows the folder's own choices.
     */
    public const array MIDDLEWARE = [
        LinkedFolderThrottleMiddleware::class.':screens,120',
        UndrawableScreenMiddleware::class,
        'cache.headers:no_store',
    ];

    public function __construct(public readonly StartMenuTabFrame $frame) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function key(): string
    {
        return ChildScreen::of(static::class)->key;
    }

    /**
     * What the tab's item says on the start screen beside its label, for the folder's project and what was chosen on the
     * tab.
     *
     * @param  ProjectContract  $project
     * @param  Option<string>  $choice
     * @return string
     */
    abstract public static function startLine(ProjectContract $project, Option $choice = new None()): string;

    /**
     * What the tab shows under the bar of tabs.
     *
     * @return list<MenuSection>
     */
    abstract protected function tabSections(): array;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return ChildScreen::of(static::class)->label();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        return [
            Menu::header($this->title(), $this->frame->line),
            ...$this->tabs(),
            ...$this->tabSections(),
            Menu::keys($this->tabKeys()),
        ];
    }

    /**
     * The row of tabs with this one open; none on a tab shown on its own.
     *
     * @return list<MenuSection>
     */
    private function tabs(): array
    {
        if ($this->frame->tabItems === []) {
            return [];
        }

        return [Menu::tabs('tabs', $this->frame->tabItems, $this->key())];
    }

    /**
     * The keys of every tab; a tab on its own has no other to go on to.
     *
     * @return list<MenuAction>
     */
    private function tabKeys(): array
    {
        if ($this->frame->tabItems === []) {
            return [MenuAction::choose(), MenuAction::goBack()];
        }

        return [MenuAction::next(), MenuAction::goOn(), MenuAction::goBack()];
    }
}
