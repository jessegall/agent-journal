<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\TerminalMenus\Data\MenuResponseData;
use Domain\Profiles\ProfilesDomain;
use Domain\Terminals\Http\Requests\StartMenuRequest;
use Domain\Terminals\Menus\ProfileMenuReader;

/**
 * Answers the profiles tab of the terminal's start screen.
 */
#[RequiresOptionalDomain(ProfilesDomain::class)]
final readonly class ShowProfileMenuController
{
    public function __construct(private ProfileMenuReader $reader) {}

    /**
     * The profiles a chat in the folder's project can start on.
     */
    public function __invoke(StartMenuRequest $request): MenuResponseData
    {
        $project = $request->project();

        return $this->reader->profileMenuOf($project, $request->selection())->toMenuResponse();
    }
}
