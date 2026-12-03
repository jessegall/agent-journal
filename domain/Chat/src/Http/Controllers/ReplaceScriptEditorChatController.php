<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponses;
use App\Profiles\Data\ProfileKey;
use Domain\Chat\Commands\ReplaceScriptEditorChat\ReplaceScriptEditorChatCommand;
use Illuminate\Http\RedirectResponse;

final readonly class ReplaceScriptEditorChatController
{
    #[Dispatches(ReplaceScriptEditorChatCommand::class)]
    public function __invoke(
        string $profile,
        string $placement,
        CommandBus $commands,
        PageActionResponses $responses,
    ): RedirectResponse {
        $commands->run(new ReplaceScriptEditorChatCommand(ProfileKey::fromString($profile), $placement));

        return $responses->back();
    }
}
