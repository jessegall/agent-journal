<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Controllers;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Responses\PageActionResponder;
use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\Commands\RemoveScriptEditor\RemoveScriptEditorCommand;
use Illuminate\Http\RedirectResponse;

/**
 * @deprecated
 */
final readonly class RemoveScriptEditorController
{
    #[DispatchesCommand(RemoveScriptEditorCommand::class)]
    public function __invoke(
        string $profile,
        string $position,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $commands->run(new RemoveScriptEditorCommand(StartProfileKey::fromString($profile), $position));

        return $responses->back();
    }
}
