<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\StopAllowingAllActionsInChat;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Integrations\Models\DescribedService;

#[RequiresOptionalDomain(ChatDomain::class)]
#[Handles(StopAllowingAllActionsInChatCommand::class)]
final readonly class StopAllowingAllActionsInChatHandler extends CommandHandler
{
    /**
     * Requests the owner's approval in the chat again; only the service's owner may.
     */
    public function handle(
        StopAllowingAllActionsInChatCommand $command,
        DescribedService $service,
        Actor $actor,
    ): void {
        $service->stopAllowingAllIn($command->inboxId, $actor);
    }
}
