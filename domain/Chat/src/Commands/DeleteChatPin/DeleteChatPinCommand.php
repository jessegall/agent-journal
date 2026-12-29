<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\DeleteChatPin;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Chat\Commands\ChatCommand;
use Domain\Chat\Models\ChatPin;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Closes a pin at the top of a chat, for everyone in it; an agent closes only its own.
 *
 * @extends ChatCommand<null>
 */
#[PageCommand]
#[Policy(Inbox::class, Authorize::Use)]
final readonly class DeleteChatPinCommand extends ChatCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        #[Target(ChatPin::class)]
        public string $pinId,
    ) {}
}
