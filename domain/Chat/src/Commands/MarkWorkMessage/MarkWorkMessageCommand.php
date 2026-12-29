<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\MarkWorkMessage;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Chat\Commands\ChatCommand;
use Domain\Chat\Resources\ChatMarkResource;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Puts what the acting agent and its child agent wrote each other in the agent's chat.
 *
 * @extends ChatCommand<ChatMarkResource>
 */
final readonly class MarkWorkMessageCommand extends ChatCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $inboxId
     * @param  string  $workMessageId
     * @param  Option<string>  $bulkId  what the messages to several agents have in common; none for any other
     */
    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        public string $workMessageId,
        public Option $bulkId = new None(),
    ) {}
}
