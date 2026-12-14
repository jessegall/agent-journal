<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Http\TerminalMenus\Data\MenuResponseData;
use Domain\Terminals\Http\Requests\TerminalRequest;
use Domain\Terminals\Menus\TerminalChatsMenuReader;

/**
 * Answers the earlier conversations screen of the folder's owner in its project.
 */
final readonly class ShowTerminalChatsMenuController
{
    public function __construct(private TerminalChatsMenuReader $reader) {}

    /**
     * The screen of the owner's conversations in the folder's project.
     */
    public function __invoke(TerminalRequest $request): MenuResponseData
    {
        $project = $request->project();

        return $this->reader->chatsMenuOf($project)->toMenuResponse();
    }
}
