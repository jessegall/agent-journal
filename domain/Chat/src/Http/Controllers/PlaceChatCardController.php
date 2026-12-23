<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Engine\Bus\CommandBus;
use Domain\Chat\Commands\PlaceChatCard\PlaceChatCardCommand;
use Domain\Chat\Http\Requests\PlaceChatCardRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Opens a floating card of the chat at another place for the viewer.
 */
final readonly class PlaceChatCardController
{
    public function __construct(private CommandBus $commands, private Redirector $redirect) {}

    /**
     * Moves the card and goes back to the chat.
     */
    public function __invoke(PlaceChatCardRequest $request): RedirectResponse
    {
        $this->commands->dispatch(new PlaceChatCardCommand($request->cardKey(), $request->place()));

        return $this->redirect->back();
    }
}
