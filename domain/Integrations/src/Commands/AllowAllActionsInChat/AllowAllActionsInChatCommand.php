<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\AllowAllActionsInChat;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Integrations\Commands\IntegrationAccountCommand;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Resources\IntegrationAccountResource;

/**
 * Lets the agents of a chat do everything with the account, without asking its owner each time.
 *
 * @extends IntegrationAccountCommand<IntegrationAccountResource>
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class AllowAllActionsInChatCommand extends IntegrationAccountCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(IntegrationAccount::class)]
        public string $accountId,
        public string $inboxId,
    ) {}
}
