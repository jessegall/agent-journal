<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Controllers\Pages;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Profiles\ApplyProfileSettingsRequest;
use App\Http\Responses\PageActionResponder;
use Domain\Profiles\Commands\ApplyProfileSettings\ApplyProfileSettingsCommand;
use App\Profiles\ProfileKey;
use Illuminate\Http\RedirectResponse;

final readonly class ApplyProfileSettingsController
{
    #[DispatchesCommand(ApplyProfileSettingsCommand::class)]
    public function __invoke(
        string $profile,
        ApplyProfileSettingsRequest $request,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $version = $request->toData();
        $key = ProfileKey::fromString($profile);
        $command = new ApplyProfileSettingsCommand($key, $version->settingsVersion, $version->activeRevision);
        $next = $commands->run($command)->get();

        return $responses->backWith('settingsVersion', $next);
    }
}
