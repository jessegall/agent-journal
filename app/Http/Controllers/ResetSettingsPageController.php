<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Attributes\RefreshesAppContext;
use App\Http\Requests\Settings\SettingsGroupRequest;
use App\Http\Responses\PageActionResponses;
use App\Settings\Commands\ResetSettingsOverrides\ResetSettingsOverridesCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Takes every changed setting of one group back to its default as one action, against the revision the page read; a
 * group changed meanwhile is refused with its current revision.
 */
#[RefreshesAppContext]
final readonly class ResetSettingsPageController
{
    #[Dispatches(ResetSettingsOverridesCommand::class)]
    public function __invoke(
        SettingsGroupRequest $request,
        CommandBus $commands,
        PageActionResponses $responses,
    ): RedirectResponse {
        $reset = new ResetSettingsOverridesCommand($request->owner(), $request->group(), $request->expectedRevision());
        $commands->run($reset);

        return $responses->backWithNotice('Settings reset to their defaults');
    }
}
