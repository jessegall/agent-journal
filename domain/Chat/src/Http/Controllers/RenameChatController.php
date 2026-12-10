<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Responses\PageActionResponder;
use Domain\Chat\Commands\RenameChat\RenameChatCommand;
use Domain\Chat\Http\Requests\RenameChatRequest;
use Illuminate\Http\RedirectResponse;

/**
 * @deprecated
 */
final readonly class RenameChatController
{
    #[DispatchesCommand(RenameChatCommand::class)]
    public function __invoke(
        string $chat,
        RenameChatRequest $request,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $commands->run(new RenameChatCommand($chat, $request->name()));

        return $responses->back();
    }
}
