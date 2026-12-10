<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Requests\Settings\SettingsGroupRequest;
use App\Deprecated\Http\Responses\PageActionResponder;
use App\Deprecated\Settings\Commands\ResetSettingsOverrides\ResetSettingsOverridesCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Takes every changed setting of one group back to its default as one action, against the revision the page read; a
 * group changed meanwhile is refused with its current revision.
 *
 * @deprecated
 */
final readonly class ResetSettingsPageController
{
    #[DispatchesCommand(ResetSettingsOverridesCommand::class)]
    public function __invoke(
        SettingsGroupRequest $request,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $reset = new ResetSettingsOverridesCommand($request->owner(), $request->group(), $request->expectedRevision());
        $commands->run($reset);

        return $responses->backWithNotice('Settings reset to their defaults');
    }
}
