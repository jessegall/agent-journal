<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\MoveChatTab;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Chat\Commands\ChatCommand;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Moves the actor's chat tab between the supplied neighbors.
 *
 * @extends ChatCommand<null>
 */
final readonly class MoveChatTabCommand extends ChatCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $chatId
     * @param  Option<string>  $afterChatId  the chat whose tab comes before the moved one; none for the first tab
     * @param  Option<string>  $beforeChatId  the chat whose tab comes after the moved one; none for the last tab
     */
    public function __construct(
        #[Target(Inbox::class)]
        public string $chatId,
        #[Target(Inbox::class, mustBeFound: true)]
        public Option $afterChatId = new None(),
        #[Target(Inbox::class, mustBeFound: true)]
        public Option $beforeChatId = new None(),
    ) {}
}
