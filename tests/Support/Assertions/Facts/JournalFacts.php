<?php

declare(strict_types=1);

namespace Tests\Support\Assertions\Facts;

use App\Accounts\Models\Account;
use App\Agents\Models\Agent;
use Tests\Support\Assertions\Contracts\Facts;

/**
 * The test journal's facts, the root an assertion starts from: its agents, by the name the test gave each, and its
 * accounts; each is read only when asked.
 */
final readonly class JournalFacts implements Facts
{
    /**
     * @param  array<string, Agent>  $agents
     */
    public function __construct(private array $agents) {}

    public function facts(): array
    {
        return [
            'agents' => fn () => array_map(fn (Agent $agent) => new AgentFacts($agent), $this->agents),
            'accounts' => fn () => array_map(
                fn (Account $account) => new AccountFacts($account),
                Account::query()->orderBy('id')->get()->all(),
            ),
        ];
    }
}
