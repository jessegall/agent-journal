<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use App\Http\TerminalMenus\Menu;
use Domain\Projects\Dtos\ProjectConnection;
use Domain\Projects\Models\Project;
use Domain\Terminals\Dtos\StartMenuTabFrame;
use Override;
use PhpOption\Option;

/**
 * The files of a linked folder on the start screen: the folder, the state of the copy the journal holds, and the
 * project's page, which opens in the browser.
 */
final class ProjectFilesMenu extends StartMenuTab
{
    /**
     * The name of the route that answers the tab.
     */
    public const string ROUTE = 'terminals.menus.project-files';

    public function __construct(StartMenuTabFrame $frame, public readonly ProjectConnection $connection)
    {
        parent::__construct($frame);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'project-files';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function label(): string
    {
        return __('terminals.menus.project_files.label');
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
        return 20;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function startLine(Project $project, Option $choice): string
    {
        return ProjectConnection::from($project)->copyState;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return __('terminals.menus.project_files.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tabSections(): array
    {
        $folder = ListPageItemData::of('folder', __('terminals.menus.project_files.folder'), Icon::Terminal, '');
        $copy = ListPageItemData::of('copy', __('terminals.menus.project_files.copy'), Icon::Terminal, '');
        $page = ListPageItemData::of('page', __('terminals.menus.project_files.page'), Icon::Terminal, $this->connection->page);

        return [
            Menu::report('connection', [
                $folder->withLine($this->connection->folder),
                $copy->withLine($this->connection->copyState),
            ]),
            Menu::list('files', [
                ListPageItemData::of('send', __('terminals.menus.project_files.send'), Icon::Terminal, ''),
                ListPageItemData::of('get', __('terminals.menus.project_files.get'), Icon::Terminal, ''),
                $page,
            ]),
        ];
    }
}
