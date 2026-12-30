<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Drivers\Accounts\Contracts\AccountContract;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Http\Data\AccountLimitsData;
use App\Http\Data\UsageData;
use Domain\Chat\Data\ChatAgentUsageData;
use Domain\Core\Agents\Contracts\AgentContract;

/**
 * Reads what an agent has in use: its context and the subscription of its account.
 */
final readonly class ChatAgentUsageReader
{
    public function __construct(private DriverRunStore $runs, private AgentAccountReader $accounts) {}

    /**
     * What the agent has in use as last reported; none while nothing was.
     *
     * @param  AgentContract  $agent
     * @param  Option<int>  $contextPercent  how full its context is, when that was just reported; read when left out
     * @return Option<ChatAgentUsageData>
     */
    public function usageOf(AgentContract $agent, Option $contextPercent = new None()): Option
    {
        $percent = $this->percent($agent, $contextPercent);
        $context = $percent->map(UsageData::ofContext(...));

        $accountLimits = $this->accounts->accountOf($agent)->flatMap(
            static fn (AccountContract $account): Option => AccountLimitsData::ofLimits($account->usageLimits),
        );

        $usage = ChatAgentUsageData::from([
            'context' => $context,
            'accountLimits' => $accountLimits,
        ]);

        return Option::when($usage->isReported(), static fn (): ChatAgentUsageData => $usage);
    }

    /**
     * How full the context of the agent is, as its newest run reported it.
     *
     * @param  AgentContract  $agent
     * @return Option<int>
     */
    private function contextPercentOf(AgentContract $agent): Option
    {
        return $this->runs->findFirst(DriverRunFilters::byActors($agent->actorId)->reportingContext())
            ->flatMap(static fn (DriverRunContract $run): Option => $run->contextPercent);
    }

    /**
     * The context percentage given, or else the one the run reports.
     *
     * @param  AgentContract  $agent
     * @param  Option<int>  $contextPercent
     * @return Option<int>
     */
    private function percent(AgentContract $agent, Option $contextPercent = new None()): Option
    {
        if ($contextPercent->isDefined()) {
            return $contextPercent;
        }

        return $this->contextPercentOf($agent);
    }
}
