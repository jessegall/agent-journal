<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Engine\Bus\CommandBus;
use Domain\Chat\Commands\AddFavoriteChat\AddFavoriteChatCommand;
use Domain\Chat\Http\Requests\ChatFavoriteRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Routing\Redirector;

/**
 * Makes a chat one of the viewer's favorites, which stand first in the list of chats.
 */
final readonly class AddChatFavoriteController
{
    public function __construct(private CommandBus $commands, private Redirector $redirect) {}

    /**
     * Adds the favorite and goes back. A request for JSON, sent by a page that is already left, gets nothing back.
     */
    public function __invoke(ChatFavoriteRequest $request): RedirectResponse|Response
    {
        $this->commands->dispatch(new AddFavoriteChatCommand($request->recordId()));

        if ($request->expectsJson()) {
            return new Response(status: Response::HTTP_NO_CONTENT);
        }

        return $this->redirect->back();
    }
}
