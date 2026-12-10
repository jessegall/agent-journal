<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Controllers;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Responses\PageActionResponder;
use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\Commands\StartScriptEditorChat\StartScriptEditorChatCommand;
use Illuminate\Http\RedirectResponse;

/**
 * @deprecated
 */
final readonly class StartScriptEditorChatController
{
    #[DispatchesCommand(StartScriptEditorChatCommand::class)]
    public function __invoke(
        string $profile,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $commands->run(new StartScriptEditorChatCommand(StartProfileKey::fromString($profile)));

        return $responses->back();
    }
}
