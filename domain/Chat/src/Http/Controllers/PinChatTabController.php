<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Engine\Bus\CommandBus;
use Domain\Chat\Commands\PinChat\PinChatCommand;
use Domain\Chat\Http\Requests\ChatPinRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Pins the viewer's tab of a chat, so it stands first and is always shown.
 */
final readonly class PinChatTabController
{
    public function __construct(private CommandBus $commands, private Redirector $redirect) {}

    /**
     * Changes the tab and goes back.
     */
    public function __invoke(ChatPinRequest $request): RedirectResponse
    {
        $this->commands->dispatch(new PinChatCommand($request->recordId()));

        return $this->redirect->back();
    }
}
