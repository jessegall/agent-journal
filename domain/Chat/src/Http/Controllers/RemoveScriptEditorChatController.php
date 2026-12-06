<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponses;
use App\Profiles\ProfileKey;
use Domain\Chat\Commands\RemoveScriptEditorChat\RemoveScriptEditorChatCommand;
use Illuminate\Http\RedirectResponse;

final readonly class RemoveScriptEditorChatController
{
    #[DispatchesCommand(RemoveScriptEditorChatCommand::class)]
    public function __invoke(
        string $profile,
        string $position,
        CommandBus $commands,
        PageActionResponses $responses,
    ): RedirectResponse {
        $commands->run(new RemoveScriptEditorChatCommand(ProfileKey::fromString($profile), $position));

        return $responses->back();
    }
}
