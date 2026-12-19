<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Menu;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Terminals\Dto\StartMenuTabFrame;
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

    public function __construct(StartMenuTabFrame $frame, public readonly ProjectContract $project)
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
    public static function startLine(ProjectContract $project, Option $choice = new None()): string
    {
        return $project->copyState();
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
    protected function textPrefix(): string
    {
        return 'terminals.menus.project_files';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tabSections(): array
    {
        $folder = $this->item('folder');
        $copy = $this->item('copy');
        $pageItem = $this->item('page');
        $send = $this->item('send');
        $get = $this->item('get');

        foreach ($this->project->linkedFolder() as $location) {
            $folder = $folder->withLine($location);
        }

        return [
            Menu::report('connection', [$folder, $copy->withLine($this->project->copyState())]),
            Menu::list('files', [
                $send->onSelect(MenuAction::item('start_transfer', ['direction' => 'send'])),
                $get->onSelect(MenuAction::item('start_transfer', ['direction' => 'get'])),
                $pageItem->onSelect(MenuAction::openPage(route('projects.show', $this->project->id))),
            ]),
        ];
    }
}
