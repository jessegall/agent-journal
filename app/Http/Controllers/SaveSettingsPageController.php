<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Settings\SaveSettingsRequest;
use App\Http\Responses\PageActionResponder;
use App\Settings\Commands\SaveSettings\SaveSettingsCommand;
use App\Settings\Dtos\SubmittedSetting;
use Illuminate\Http\RedirectResponse;

/**
 * Saves the values changed on the settings page as one action, against the revision the page read.
 *
 * @deprecated
 */
final readonly class SaveSettingsPageController
{
    #[DispatchesCommand(SaveSettingsCommand::class)]
    public function __invoke(
        SaveSettingsRequest $request,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $settings = SubmittedSetting::listOf($request->values());
        $save = new SaveSettingsCommand($request->owner(), $settings, $request->expectedRevision());
        $commands->run($save);

        return $responses->back();
    }
}
