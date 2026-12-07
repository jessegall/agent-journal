<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use App\Profiles\ProfileKey;
use Domain\Profiles\Commands\ReplaceScriptEditorChat\ReplaceScriptEditorChatCommand;
use Illuminate\Http\RedirectResponse;

final readonly class ReplaceScriptEditorChatController
{
    #[DispatchesCommand(ReplaceScriptEditorChatCommand::class)]
    public function __invoke(
        string $profile,
        string $position,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $commands->run(new ReplaceScriptEditorChatCommand(ProfileKey::fromString($profile), $position));

        return $responses->back();
    }
}
