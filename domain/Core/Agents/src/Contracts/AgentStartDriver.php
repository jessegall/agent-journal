<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Drivers\Accounts\Contracts\AccountContract;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use Domain\Core\Agents\Dto\AgentStartRequest;
use Domain\Core\Agents\Dto\PreparedAgentStart;
use Domain\Core\Agents\Dto\StartedAgent;
use Generator;

/**
 * Starts agents in one sort of place, such as the server or a terminal on the user's machine.
 */
interface AgentStartDriver
{
    /**
     * Whether the place is one of this driver, also while nothing can start there.
     */
    public function accepts(AgentPlace $place): bool;

    /**
     * The accounts of the provider a new agent could start on there, the one the place takes first in front.
     *
     * @param  AgentStartRequest  $request
     * @param  AccountProvider  $provider
     * @return list<AccountContract>
     */
    public function accountsOn(AgentStartRequest $request, AccountProvider $provider): array;

    /**
     * The program and the account the agent runs on there; refused when the place cannot take it.
     */
    public function prepare(AgentStartRequest $request): PreparedAgentStart;

    /**
     * Records the work the place takes up after the commit, and gives the agent with what was opened for it.
     *
     * @param  PreparedAgentStart  $plan
     * @param  StartedAgent  $subject
     * @return Generator<int, BusMessage, mixed, StartedAgent>
     */
    public function start(PreparedAgentStart $plan, StartedAgent $subject): Generator;
}
