<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Engine\Bus\CommandBus;
use Domain\Chat\Commands\MoveChatTab\MoveChatTabCommand;
use Domain\Chat\Http\Requests\ChatMoveRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Moves the viewer's tab of a chat between two other tabs.
 */
final readonly class MoveChatTabController
{
    public function __construct(private CommandBus $commands, private Redirector $redirect) {}

    /**
     * Keeps the tab where the viewer dropped it and goes back.
     */
    public function __invoke(ChatMoveRequest $request): RedirectResponse
    {
        $command = new MoveChatTabCommand($request->recordId(), $request->afterInboxId(), $request->beforeInboxId());
        $this->commands->dispatch($command);

        return $this->redirect->back();
    }
}
