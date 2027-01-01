<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Http\TerminalMenus\Data\MenuResponseData;
use Domain\Terminals\Http\Requests\TerminalMenuStartRequest;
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
    public function __invoke(TerminalMenuStartRequest $request): MenuResponseData
    {
        $project = $request->project();
        $options = $this->reader->optionsFor($request->ownerId(), $request->selection());

        foreach ($request->notice() as $notice) {
            return $this->reader->noticedMenuOf($project, $options, $notice)->toMenuResponse();
        }

        return $this->reader->startMenuOf($project, $options)->toMenuResponse();
    }
}
