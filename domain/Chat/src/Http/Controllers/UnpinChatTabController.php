<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Engine\Bus\CommandBus;
use Domain\Chat\Commands\UnpinChat\UnpinChatCommand;
use Domain\Chat\Http\Requests\ChatUnpinRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Takes the viewer's tab of a chat off its pinned tabs.
 */
final readonly class UnpinChatTabController
{
    public function __construct(private CommandBus $commands, private Redirector $redirect) {}

    /**
     * Changes the tab and goes back.
     */
    public function __invoke(ChatUnpinRequest $request): RedirectResponse
    {
        $this->commands->dispatch(new UnpinChatCommand($request->recordId()));

        return $this->redirect->back();
    }
}
