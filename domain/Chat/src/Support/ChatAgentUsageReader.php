<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Http\Data\AccountLimitsData;
use App\Http\Data\UsageData;
use Domain\Chat\Data\ChatAgentUsageData;
use Domain\Core\Agents\Contracts\AgentContract;

/**
 * Reads what an agent has in use: its context and the subscription of its account.
 */
final readonly class ChatAgentUsageReader
{
    public function __construct(private DriverRunStore $runs) {}

    /**
     * What the agent has in use as last reported; none while nothing was.
     *
     * @param  AgentContract  $agent
     * @return Option<ChatAgentUsageData>
     */
    public function usageOf(AgentContract $agent): Option
    {
        $context = $this->runs->contextPercentOf([$agent->actorId])->map(UsageData::ofContext(...));
        $accountLimits = Account::findById($agent->accountId)->flatMap(AccountLimitsData::ofAccount(...));
        $usage = ChatAgentUsageData::from([
            'context' => $context,
            'accountLimits' => $accountLimits,
        ]);

        return Option::when($usage->isReported(), static fn (): ChatAgentUsageData => $usage);
    }
}
