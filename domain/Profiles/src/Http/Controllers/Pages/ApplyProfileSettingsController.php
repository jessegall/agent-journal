<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Controllers\Pages;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use App\Sessions\Support\StartProfileKey;
use Domain\Profiles\Commands\ApplyProfileSettings\ApplyProfileSettingsCommand;
use Domain\Profiles\Http\Requests\ApplyProfileSettingsRequest;
use Illuminate\Http\RedirectResponse;

/**
 * @deprecated
 */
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
        $key = StartProfileKey::fromString($profile);
        $command = new ApplyProfileSettingsCommand($key, $version->settingsVersion, $version->activeRevision);
        $next = $commands->run($command)->get();

        return $responses->backWith('settingsVersion', $next);
    }
}
