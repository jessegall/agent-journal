<?php

declare(strict_types=1);

namespace App\Http\Controllers\Pages;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Profiles\ApplyProfileSettingsRequest;
use App\Http\Responses\PageActionResponses;
use App\Profiles\Commands\ApplyProfileSettings\ApplyProfileSettingsCommand;
use App\Profiles\Data\ProfileKey;
use Illuminate\Http\RedirectResponse;

final readonly class ApplyProfileSettingsController
{
    #[Dispatches(ApplyProfileSettingsCommand::class)]
    public function __invoke(
        string $profile,
        ApplyProfileSettingsRequest $request,
        CommandBus $commands,
        PageActionResponses $responses,
    ): RedirectResponse {
        $input = $request->toData();
        $version = $input;
        $next = $commands->run(new ApplyProfileSettingsCommand(
            ProfileKey::fromString($profile), $version->settingsVersion, $version->activeRevision,
        ));

        return $responses->backWith('settingsVersion', $next);
    }
}
