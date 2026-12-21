<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\AddInboxFavorite;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Models\Inbox;

#[Handles(AddInboxFavoriteCommand::class)]
final readonly class AddInboxFavoriteHandler extends CommandHandler
{
    /**
     * Makes the inbox one of the actor's favorites.
     */
    public function handle(Inbox $inbox, Actor $actor): Inbox
    {
        $inbox->addFavoriteOf($actor);

        return $inbox;
    }
}
