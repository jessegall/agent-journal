<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Assertions\Facts;

use App\Deprecated\Accounts\Models\Account;
use App\Agents\Models\Agent;
use Tests\Deprecated\Support\Assertions\Contracts\FactScope;
use Tests\Deprecated\Support\Assertions\Facts\AgentFact;
use Tests\Deprecated\Support\Assertions\Facts\AccountFact;

/**
 * The test journal's facts, the root an assertion starts from: its agents, by the name the test gave each, and its
 * accounts; each is read only when asked.
 */
final readonly class JournalFact implements FactScope
{
    /**
     * @param  array<string, Agent>  $agents
     */
    public function __construct(private array $agents) {}

    public function facts(): array
    {
        return [
            'agents' => fn () => array_map(fn (Agent $agent) => new AgentFact($agent), $this->agents),
            'accounts' => fn () => array_map(
                fn (Account $account) => new AccountFact($account),
                Account::query()->orderBy('id')->get()->all(),
            ),
        ];
    }
}
