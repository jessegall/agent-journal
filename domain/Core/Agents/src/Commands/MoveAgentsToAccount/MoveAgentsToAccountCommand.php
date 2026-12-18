<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\MoveAgentsToAccount;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Drivers\Accounts\Models\Account;
use Domain\Core\Agents\Commands\AgentCommand;
use Domain\Core\Agents\Resources\AgentResource;
use Illuminate\Support\Collection;

/**
 * Moves the agents of a provider whose account is gone to this account.
 *
 * @extends AgentCommand<Collection<int, AgentResource>>
 */
final readonly class MoveAgentsToAccountCommand extends AgentCommand
{
    public function __construct(
        #[Target(Account::class)]
        public string $accountId,
    ) {}
}
