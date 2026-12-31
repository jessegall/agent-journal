<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use App\Http\TerminalMenus\Menu;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Terminals\Dto\StartMenuTabFrame;
use Override;

/**
 * The connection of a folder on the start screen: the journal and project it belongs to, and how each driver signs in.
 */
#[ChildScreen('connection', self::ROUTE, 'terminals.menus.connection.label', Icon::Terminal, 10)]
final class ConnectionMenu extends StartMenuTab
{
    /**
     * The name of the route that answers the tab.
     */
    public const string ROUTE = 'terminals.menus.connection';

    /**
     * @param  StartMenuTabFrame  $frame
     * @param  list<TerminalMenuItemData>  $connectionItems
     */
    public function __construct(
        StartMenuTabFrame $frame,
        public readonly array $connectionItems,
    ) {
        parent::__construct($frame);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function startLine(ProjectContract $project, Option $choice = new None()): string
    {
        return $project->name;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tabSections(): array
    {
        return [Menu::report('connected', $this->connectionItems)];
    }
}
