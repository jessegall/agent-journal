<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\ChooseAgentSettings;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Terminals\Dto\StartSelection;

/**
 * Has an agent go on with the choices of the menu of its terminal.
 */
#[Handles(ChooseAgentSettingsCommand::class)]
final readonly class ChooseAgentSettingsHandler extends CommandHandler
{
    public function __construct(private AgentsApi $agents) {}

    /**
     * Another account switches the agent, the same one only updates it.
     */
    public function handle(ChooseAgentSettingsCommand $command): void
    {
        $agent = $this->agents->findOrFailById($command->agentId);

        foreach ($command->accountId->filter(self::isAccountSwitch($agent, ?)) as $accountId) {
            $this->agents->switchAccount($agent->id, $accountId, $command->model, $command->effort);

            return;
        }

        $this->agents->update($agent->id, $command->model, $command->effort);
    }

    /**
     * Whether the chosen account is another than the agent's own, or takes back a change that still waits. The driver's
     * login on the machine never is.
     */
    private static function isAccountSwitch(AgentContract $agent, string $accountId): bool
    {
        $isOther = $accountId !== $agent->accountId || $agent->nextChoice->isDefined();

        return $isOther && $accountId !== StartSelection::MACHINE_LOGIN;
    }
}
