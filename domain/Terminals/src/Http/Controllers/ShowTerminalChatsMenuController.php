<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Http\TerminalMenus\Data\MenuResponseData;
use Domain\Terminals\Http\Requests\TerminalChatsMenuRequest;
use Domain\Terminals\Menus\TerminalChatsMenuReader;

/**
 * Answers the earlier conversations screen of the folder's owner in its project.
 */
final readonly class ShowTerminalChatsMenuController
{
    public function __construct(private TerminalChatsMenuReader $reader) {}

    /**
     * The screen of the owner's conversations in the folder's project, with the times of the terminal's machine.
     */
    public function __invoke(TerminalChatsMenuRequest $request): MenuResponseData
    {
        $project = $request->project();

        return $this->reader->chatsMenuOf($project, $request->timeZone(), $request->program())->toMenuResponse();
    }
}
