<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Http\TerminalMenus\Data\MenuResponseData;
use Domain\Terminals\Http\Requests\TerminalMenuProfilesRequest;
use Domain\Terminals\Menus\ProfileMenuReader;

/**
 * Answers the profiles tab of the terminal's start screen.
 */
final readonly class ShowProfileMenuController
{
    public function __construct(private ProfileMenuReader $reader) {}

    /**
     * The profiles a chat in the folder's project can start on.
     */
    public function __invoke(TerminalMenuProfilesRequest $request): MenuResponseData
    {
        $project = $request->project();

        return $this->reader->profileMenuOf($project, $request->selection())->toMenuResponse();
    }
}
