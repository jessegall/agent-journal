<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponses;
use App\Profiles\ProfileKey;
use Domain\Chat\Commands\StartScriptEditorChat\StartScriptEditorChatCommand;
use Illuminate\Http\RedirectResponse;

final readonly class StartScriptEditorChatController
{
    #[DispatchesCommand(StartScriptEditorChatCommand::class)]
    public function __invoke(
        string $profile,
        CommandBus $commands,
        PageActionResponses $responses,
    ): RedirectResponse {
        $commands->run(new StartScriptEditorChatCommand(ProfileKey::fromString($profile)));

        return $responses->back();
    }
}
