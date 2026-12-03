<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Attributes\RefreshesAppContext;
use App\Http\Requests\Settings\SaveSettingsRequest;
use App\Http\Responses\PageActionResponses;
use App\Settings\Commands\SaveSettings\SaveSettingsCommand;
use App\Settings\Dtos\SubmittedSetting;
use Illuminate\Http\RedirectResponse;

/**
 * Saves the values changed on the settings page as one action, against the revision the page read.
 */
#[RefreshesAppContext]
final readonly class SaveSettingsPageController
{
    #[Dispatches(SaveSettingsCommand::class)]
    public function __invoke(
        SaveSettingsRequest $request,
        CommandBus $commands,
        PageActionResponses $responses,
    ): RedirectResponse {
        $settings = SubmittedSetting::listOf($request->values());
        $save = new SaveSettingsCommand($request->owner(), $settings, $request->expectedRevision());
        $commands->run($save);

        return $responses->back();
    }
}
