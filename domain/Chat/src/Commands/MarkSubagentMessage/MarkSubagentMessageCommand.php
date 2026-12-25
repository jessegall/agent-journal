<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\MarkSubagentMessage;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Chat\Commands\ChatCommand;
use Domain\Chat\Resources\ChatMarkResource;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Puts what the acting agent and its subagent wrote each other in the agent's chat.
 *
 * @extends ChatCommand<ChatMarkResource>
 */
final readonly class MarkSubagentMessageCommand extends ChatCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        public string $subagentMessageId,
    ) {}
}
