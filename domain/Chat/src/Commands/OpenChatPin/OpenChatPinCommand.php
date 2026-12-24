<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\OpenChatPin;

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
 * Records that the actor opened a pin at the top of a chat, so it no longer stands out as new for them.
 *
 * @extends ChatCommand<null>
 */
#[PageCommand]
#[Policy(Inbox::class, Authorize::Read)]
final readonly class OpenChatPinCommand extends ChatCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Inbox::class)]
        public string $chatId,
        #[Target(ChatPin::class)]
        public string $pinId,
    ) {}
}
