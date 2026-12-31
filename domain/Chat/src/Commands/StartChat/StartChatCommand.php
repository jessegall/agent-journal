<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\StartChat;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Chat\Commands\ChatCommand;
use Domain\Chat\Data\StartChatData;
use Domain\Chat\Data\StartedChatData;
use Domain\Core\Agents\Contracts\StartsOutsideDispatch;
use Override;

/**
 * Starts a chat between the user of the acting agent's chat and a new agent, with a first message of the acting agent,
 * which takes no further part in it.
 *
 * @extends ChatCommand<StartedChatData>
 */
#[Atomic]
final readonly class StartChatCommand extends ChatCommand implements AuthenticatedCommand, StartsOutsideDispatch
{
    use HasAuthenticatedActor;

    public function __construct(public string $inboxId, public StartChatData $data) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function startsOutsideDispatch(): bool
    {
        return true;
    }
}
