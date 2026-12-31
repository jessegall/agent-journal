<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\CreateAgent;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Drivers\Accounts\Models\Account;
use Domain\Core\Agents\Commands\AgentCommand;
use Domain\Core\Agents\Contracts\StartsOutsideDispatch;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Resources\AgentResource;
use Override;

/**
 * Creates an agent on the account, with a name and the next agent number.
 *
 * @extends AgentCommand<AgentResource>
 */
final readonly class CreateAgentCommand extends AgentCommand implements StartsOutsideDispatch
{
    /**
     * @param  string  $accountId
     * @param  CreateAgentData  $data
     * @param  bool  $isPartOfStart  whether a start makes the agent, which is judged as a whole
     */
    public function __construct(
        #[Target(Account::class)]
        public string $accountId,
        public CreateAgentData $data,
        public bool $isPartOfStart = false,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function startsOutsideDispatch(): bool
    {
        return ! $this->isPartOfStart;
    }
}
