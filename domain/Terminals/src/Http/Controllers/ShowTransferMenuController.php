<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Http\TerminalMenus\Data\MenuResponseData;
use Domain\Terminals\Http\Requests\ShowTransferMenuRequest;
use Domain\Terminals\Menus\TransferMenuReader;

/**
 * Answers the screen of a transfer of files at the step it is at.
 */
final readonly class ShowTransferMenuController
{
    public function __construct(private TransferMenuReader $reader) {}

    /**
     * The transfer's screen, without the Git history until the user sends it along.
     */
    public function __invoke(ShowTransferMenuRequest $request): MenuResponseData
    {
        $menu = $this->reader->transferMenuOf($request->project(), $request->transfer(), $request->includesHistory());

        return $menu->toMenuResponse();
    }
}
