<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use App\Http\TerminalMenus\Menu;
use Domain\Terminals\Dto\StartMenuTabFrame;
use Override;
use Domain\Projects\Resources\ProjectResource;

/**
 * The connection of a folder on the start screen: the journal and project it belongs to, how each program signs in, and
 * the ways to connect a project, which open in the browser.
 */
final class ConnectionMenu extends StartMenuTab
{
    /**
     * The name of the route that answers the tab.
     */
    public const string ROUTE = 'terminals.menus.connection';

    /**
     * @param  StartMenuTabFrame  $frame
     * @param  list<TerminalMenuItemData>  $connectionItems
     * @param  list<TerminalMenuItemData>  $choiceItems
     */
    public function __construct(
        StartMenuTabFrame $frame,
        public readonly array $connectionItems,
        public readonly array $choiceItems,
    ) {
        parent::__construct($frame);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'connection';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function label(): string
    {
        return __('terminals.menus.connection.label');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function icon(): Icon
    {
        return Icon::Terminal;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function route(): string
    {
        return self::ROUTE;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function position(): int
    {
        return 10;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function startLine(ProjectResource $project, Option $choice = new None()): string
    {
        return $project->name;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tabSections(): array
    {
        return [
            Menu::report('connected', $this->connectionItems),
            Menu::note([__('terminals.menus.connection.connect_another')]),
            Menu::list('connect', $this->choiceItems),
        ];
    }
}
