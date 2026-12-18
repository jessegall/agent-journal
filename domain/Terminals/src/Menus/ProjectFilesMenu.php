<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\TerminalMenus\Actions\OpenPage;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use App\Http\TerminalMenus\Menu;
use Domain\Projects\Dto\ProjectConnection;
use Domain\Projects\Models\Project;
use Domain\Projects\ProjectsApi;
use Domain\Terminals\Dto\StartMenuTabFrame;
use Domain\Terminals\Menus\Actions\StartTransfer;
use Illuminate\Container\Container;
use Override;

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
    public static function startLine(Project $project, Option $choice = new None()): string
    {
        return Container::getInstance()->make(ProjectsApi::class)->connectionOf($project->id)->copyState;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('terminals.menus.project_files.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tabSections(): array
    {
        $folder = TerminalMenuItemData::of('folder', __('terminals.menus.project_files.folder'), Icon::Terminal, '');
        $copy = TerminalMenuItemData::of('copy', __('terminals.menus.project_files.copy'), Icon::Terminal, '');
        $pageItem = TerminalMenuItemData::of('page', __('terminals.menus.project_files.page'), Icon::Terminal, '');
        $send = TerminalMenuItemData::of('send', __('terminals.menus.project_files.send'), Icon::Terminal, '');
        $get = TerminalMenuItemData::of('get', __('terminals.menus.project_files.get'), Icon::Terminal, '');

        return [
            Menu::report('connection', [
                $folder->withLine($this->connection->folder),
                $copy->withLine($this->connection->copyState),
            ]),
            Menu::list('files', [
                $send->onSelect(new StartTransfer('send')),
                $get->onSelect(new StartTransfer('get')),
                $pageItem->onSelect(new OpenPage($this->connection->page)),
            ]),
        ];
    }
}
