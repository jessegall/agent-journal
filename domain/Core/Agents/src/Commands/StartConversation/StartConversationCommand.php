<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\StartConversation;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Drivers\Accounts\Models\Account;
use Domain\Core\Agents\Commands\AgentCommand;
use Domain\Core\Agents\Data\StartConversationData;
use Domain\Core\Agents\Data\StartedConversationData;

/**
 * Starts a conversation with a new agent on the account: its actor, the agent and an inbox of the two.
 *
 * @extends AgentCommand<StartedConversationData>
 */
#[Atomic]
final readonly class StartConversationCommand extends AgentCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Account::class)]
        public string $accountId,
        public StartConversationData $data,
    ) {}
}
