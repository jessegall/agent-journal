<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\AllowAllActionsInChat;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Integrations\Models\DescribedService;

#[RequiresOptionalDomain(ChatDomain::class)]
#[Handles(AllowAllActionsInChatCommand::class)]
final readonly class AllowAllActionsInChatHandler extends CommandHandler
{
    /**
     * Allows everything in the chat; only the service's owner may.
     */
    public function handle(
        AllowAllActionsInChatCommand $command,
        DescribedService $service,
        Actor $actor,
    ): void {
        $service->allowAllIn($command->inboxId, $actor);
    }
}
