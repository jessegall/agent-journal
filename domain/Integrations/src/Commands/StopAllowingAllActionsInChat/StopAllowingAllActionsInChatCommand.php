<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\StopAllowingAllActionsInChat;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Integrations\Commands\IntegrationAccountCommand;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Resources\IntegrationAccountResource;

/**
 * Makes the agents of a chat request the approval of the account's owner again before anything that does more than
 * read.
 *
 * @extends IntegrationAccountCommand<IntegrationAccountResource>
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class StopAllowingAllActionsInChatCommand extends IntegrationAccountCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(IntegrationAccount::class)]
        public string $accountId,
        public string $inboxId,
    ) {}
}
