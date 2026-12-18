<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Engine\Options\Option;
use App\Http\TerminalMenus\Data\MenuResponseData;
use Domain\Terminals\Http\Requests\StartMenuRequest;
use Domain\Terminals\Menus\StartMenuReader;

/**
 * The first screen a connected folder's journal command shows, as the terminal draws it.
 */
final readonly class ShowStartMenuController
{
    public function __construct(private StartMenuReader $reader) {}

    /**
     * Answers the start screen of the folder's project, with the choices the request names where they are still offered.
     */
    public function __invoke(StartMenuRequest $request): MenuResponseData
    {
        $project = $request->project();
        $selection = $request->selection();

        $notice = $request->notice();

        if (Option::fromText($notice)->isDefined()) {
            return $this->reader->noticedMenuOf($project, $selection, $notice)->toMenuResponse();
        }

        return $this->reader->startMenuOf($project, $selection)->toMenuResponse();
    }
}
