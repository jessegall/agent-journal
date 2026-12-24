<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateAgentChangeMark;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Carbon\CarbonInterface;
use Domain\Chat\Commands\ChatCommand;
use Domain\Chat\Data\AgentChangeData;
use Domain\Chat\Resources\ChatMarkResource;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Puts the change the acting agent runs on now in its chat.
 *
 * @extends ChatCommand<ChatMarkResource>
 */
#[InternalCommand]
final readonly class CreateAgentChangeMarkCommand extends ChatCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $inboxId
     * @param  AgentChangeData  $change
     * @param  Option<CarbonInterface>  $messageAt  when the message it stands above was written; none for the end of the chat
     */
    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        public AgentChangeData $change,
        public Option $messageAt = new None(),
    ) {}
}
