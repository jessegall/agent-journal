<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Http\TerminalMenus\Data\MenuResponseData;
use Domain\Terminals\Http\Requests\ShowConnectionMenuRequest;
use Domain\Terminals\Menus\ConnectionMenuReader;

/**
 * Answers the connection tab of the start screen.
 */
final readonly class ShowConnectionMenuController
{
    public function __construct(private ConnectionMenuReader $reader) {}

    /**
     * The connection tab of the project the folder is linked to.
     */
    public function __invoke(ShowConnectionMenuRequest $request): MenuResponseData
    {
        $project = $request->project();

        return $this->reader->connectionMenuOf($project, $request->selection())->toMenuResponse();
    }
}
