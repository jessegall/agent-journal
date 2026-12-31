<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\SwitchAgentAccount;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\Models\Account;
use Domain\Core\Agents\Data\DeliveryVersionData;
use Domain\Core\Agents\Data\SwitchAgentAccountData;
use Domain\Core\Agents\Jobs\DeliverMessage;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\TurnDelivery;
use Domain\Core\Agents\Support\AgentAccountAccess;
use Generator;

#[Handles(SwitchAgentAccountCommand::class)]
final readonly class SwitchAgentAccountHandler extends CommandHandler
{
    public function __construct(private AgentAccountAccess $access) {}

    /**
     * Puts the agent on the account, with a model and an effort its driver has. One that had no account goes on with
     * the messages that waited for it.
     */
    public function handle(
        SwitchAgentAccountCommand $command,
        Agent $agent,
        Account $account,
        SwitchAgentAccountData $data,
    ): Generator {
        if ($agent->account_id !== $command->accountId) {
            $this->access->assertMayStart($account);
        }

        $wasWithoutAccount = $agent->presentAccount()->isEmpty();

        $agent->switchTo($account, $data);

        if ($wasWithoutAccount) {
            yield from $this->resumedDeliveriesOf($agent);
        }

        return $agent;
    }

    /**
     * The turns for the newest messages that wait for the agent in each chat.
     */
    private function resumedDeliveriesOf(Agent $agent): Generator
    {
        $waiting = TurnDelivery::query()->forActorId($agent->actor_id)->waiting()->get();

        foreach ($waiting->sortByDesc('id')->unique('inbox_id') as $delivery) {
            yield new DeliverMessage($delivery->resume(DeliveryVersionData::new($delivery->version)));
        }
    }
}
