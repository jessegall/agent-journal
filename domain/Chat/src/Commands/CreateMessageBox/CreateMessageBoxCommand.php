<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateMessageBox;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Chat\Commands\ChatCommand;
use Domain\Chat\Resources\ChatMarkResource;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Puts the box of what the acting agent and other agents write to each other in its chat, from this message on.
 *
 * @extends ChatCommand<ChatMarkResource>
 */
final readonly class CreateMessageBoxCommand extends ChatCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        #[Target(Inbox::class)]
        public string $agentsInboxId,
        public string $messageId,
    ) {}
}
