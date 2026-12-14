<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Http\TerminalMenus\Data\MenuResponseData;
use Domain\Terminals\Http\Requests\TerminalRequest;
use Domain\Terminals\Menus\StartMenuReader;

/**
 * The first screen a connected folder's journal command shows, as the terminal draws it.
 */
final readonly class ShowStartMenuController
{
    public function __construct(private StartMenuReader $reader) {}

    /**
     * Answers the start screen of the folder's project.
     */
    public function __invoke(TerminalRequest $request): MenuResponseData
    {
        $project = $request->project();

        return $this->reader->startMenuOf($project)->toMenuResponse();
    }
}
