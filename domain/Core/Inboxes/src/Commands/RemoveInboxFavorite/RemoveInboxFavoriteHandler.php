<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\RemoveInboxFavorite;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Models\Inbox;

#[Handles(RemoveInboxFavoriteCommand::class)]
final readonly class RemoveInboxFavoriteHandler extends CommandHandler
{
    /**
     * Takes the inbox off the actor's favorites.
     */
    public function handle(Inbox $inbox, Actor $actor): Inbox
    {
        $inbox->removeFavoriteOf($actor);

        return $inbox;
    }
}
