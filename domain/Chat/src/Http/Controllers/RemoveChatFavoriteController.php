<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Engine\Bus\CommandBus;
use Domain\Chat\Commands\RemoveFavoriteChat\RemoveFavoriteChatCommand;
use Domain\Chat\Http\Requests\ChatUnfavoriteRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Routing\Redirector;

/**
 * Takes a chat off the viewer's favorites.
 */
final readonly class RemoveChatFavoriteController
{
    public function __construct(private CommandBus $commands, private Redirector $redirect) {}

    /**
     * Removes the favorite and goes back. A request for JSON, sent by a page that is already left, gets nothing back.
     */
    public function __invoke(ChatUnfavoriteRequest $request): RedirectResponse|Response
    {
        $this->commands->dispatch(new RemoveFavoriteChatCommand($request->recordId()));

        if ($request->expectsJson()) {
            return new Response(status: Response::HTTP_NO_CONTENT);
        }

        return $this->redirect->back();
    }
}
