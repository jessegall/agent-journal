<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Drivers\Accounts\AccountFilters;
use App\Engine\Drivers\Accounts\AccountLabels;
use App\Engine\Drivers\Accounts\Contracts\AccountsApi;
use App\Engine\Options\Option;
use Domain\Core\Agents\Contracts\AgentContract;
use Illuminate\Support\Collection;

/**
 * Reads what the accounts that agents work on are called.
 */
final readonly class AccountLabelReader
{
    public function __construct(private AccountsApi $accounts) {}

    /**
     * The name of the account of each agent, by the id of the agent; an agent whose account is gone is left out.
     *
     * @param  Collection<array-key, AgentContract>  $agents
     * @return array<string, string>
     */
    public function labelsOf(Collection $agents): array
    {
        if ($agents->isEmpty()) {
            return [];
        }

        $accountIds = $agents->pluck('accountId')->unique()->values()->all();
        $filters = AccountFilters::all()->only($accountIds);
        $labels = $this->accounts->findMany($filters, new AccountLabels())->all();
        $labelsByAgent = [];

        foreach ($agents as $agent) {
            foreach (Option::fromArraysValue($labels, $agent->accountId) as $label) {
                $labelsByAgent[$agent->id] = $label;
            }
        }

        return $labelsByAgent;
    }
}
