<?php

declare(strict_types=1);

namespace App\Http\Controllers\Pages;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Profiles\SaveProfileSettingsRequest;
use App\Http\Responses\PageActionResponses;
use App\Profiles\Commands\SaveProfileSettingsDraft\SaveProfileSettingsDraftCommand;
use App\Profiles\Data\ProfileKey;
use Illuminate\Http\RedirectResponse;

final readonly class SaveProfileSettingsController
{
    #[Dispatches(SaveProfileSettingsDraftCommand::class)]
    public function __invoke(
        string $profile,
        SaveProfileSettingsRequest $request,
        CommandBus $commands,
        PageActionResponses $responses,
    ): RedirectResponse {
        $input = $request->toData();
        $version = $input->version;
        $next = $commands->run(new SaveProfileSettingsDraftCommand(
            ProfileKey::fromString($profile), $version->settingsVersion, $version->activeRevision, $input->settings,
        ));

        return $responses->backWith('settingsVersion', $next);
    }
}
