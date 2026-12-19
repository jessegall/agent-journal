<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Http\Middleware\ActAsDriverRun;
use App\Http\TerminalMenus\Data\MenuResponseData;
use Domain\Terminals\Http\Requests\ShowSettingsMenuRequest;
use Domain\Terminals\Menus\SettingsMenuReader;

/**
 * The settings of the conversation whose run's token the request carries.
 */
final readonly class ShowSettingsMenuController
{
    public function __construct(private SettingsMenuReader $reader) {}

    /**
     * Answers the settings screen of the run's conversation.
     */
    public function __invoke(ShowSettingsMenuRequest $request): MenuResponseData
    {
        $run = ActAsDriverRun::runOf($request);

        $menu = $this->reader->settingsMenuOf(
            $run->asResource(),
            $run->isTurnOpen(),
            $request->switchKey(),
            $request->canType(),
        );

        return $menu->toMenuResponse();
    }
}
