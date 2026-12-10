<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Controllers\Pages;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Responses\PageActionResponder;
use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\Commands\SaveProfileSettingsDraft\SaveProfileSettingsDraftCommand;
use Domain\Profiles\Http\Requests\SaveProfileSettingsRequest;
use Illuminate\Http\RedirectResponse;

/**
 * @deprecated
 */
final readonly class SaveProfileSettingsController
{
    #[DispatchesCommand(SaveProfileSettingsDraftCommand::class)]
    public function __invoke(
        string $profile,
        SaveProfileSettingsRequest $request,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $input = $request->toData();
        $version = $input->version;
        $key = StartProfileKey::fromString($profile);

        $command = new SaveProfileSettingsDraftCommand(
            $key,
            settingsVersion: $version->settingsVersion,
            activeRevision: $version->activeRevision,
            settings: $input->settings,
        );

        $next = $commands->run($command)->get();

        return $responses->backWith('settingsVersion', $next);
    }
}
