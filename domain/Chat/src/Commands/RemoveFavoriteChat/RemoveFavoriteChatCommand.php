<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\RemoveFavoriteChat;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Chat\Commands\ChatCommand;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Removes the chat from the actor's favorites.
 *
 * @extends ChatCommand<null>
 */
#[PageCommand]
#[Policy(Inbox::class, Authorize::Read)]
final readonly class RemoveFavoriteChatCommand extends ChatCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Inbox::class)]
        public string $chatId,
    ) {}
}
