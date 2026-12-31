<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Claude\TerminalDriver;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Commands\SwitchAgentAccount\SwitchAgentAccountCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Data\SwitchAgentAccountData;
use Domain\Core\Agents\Resources\AgentResource;

/**
 * Seeds agents whose program stays open between their turns.
 */
trait OpensTerminalAgents
{
    /**
     * An agent whose program runs in a terminal, on the machine's own login.
     */
    private function agentInTerminal(): AgentResource
    {
        $data = CreateAgentData::new(driver: TerminalDriver::class, model: 'haiku', effort: 'low', name: 'Ada');
        $agent = $this->dispatch(new CreateAgentCommand($this->accountId(), $data));
        $tokenHash = DriverRun::hashOf('terminal-token');

        $this->dispatch(new CreateDriverRunCommand(
            $agent->actorId,
            'chat',
            $tokenHash,
            TerminalDriver::class,
            DriverRunType::Terminal,
        ));

        return $agent;
    }

    /**
     * A Claude account of the journal, chosen for the agent, by its id.
     */
    private function chosenAccountFor(AgentResource $agent): string
    {
        $accountId = $this->heldAccount(new ClaudeAccountProvider(), 'Work');
        $data = SwitchAgentAccountData::new('sonnet', 'high');

        $this->dispatch(new SwitchAgentAccountCommand($agent->id, $accountId, $data));

        return $accountId;
    }
}
