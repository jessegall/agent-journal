<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Http\TerminalMenus\Data\MenuResponseData;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\Projects;
use Domain\Terminals\Dto\StartMenuTabFrame;
use Domain\Terminals\Http\Requests\StartMenuRequest;
use Domain\Terminals\Menus\ProjectFilesMenu;
use Domain\Terminals\Menus\StartMenuTabReader;

/**
 * Answers the Files tab of the start screen.
 */
final readonly class ShowProjectFilesMenuController
{
    public function __construct(private StartMenuTabReader $tabs, private Projects $projects) {}

    /**
     * The Files tab of the project the folder is linked to.
     */
    public function __invoke(StartMenuRequest $request): MenuResponseData
    {
        $project = $request->project();
        $frame = $this->frameOf($request, $project);
        $connection = $this->projects->connectionOf($project->id);

        return new ProjectFilesMenu($frame, $connection)->toMenuResponse();
    }

    /**
     * The tabs of the start screen around the files; none for journal tools, which shows the files alone.
     */
    private function frameOf(StartMenuRequest $request, ProjectContract $project): StartMenuTabFrame
    {
        if ($request->isAlone()) {
            return $this->tabs->loneFrameOf($project);
        }

        return $this->tabs->frameOf($project, $request->selection());
    }
}
