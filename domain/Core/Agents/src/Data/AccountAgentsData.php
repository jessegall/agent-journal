<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\JournalData;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How many agents are on an account, with the names of those at work now.
 */
#[TypeScript]
final class AccountAgentsData extends JournalData
{
    /**
     * @param  string  $line
     * @param  list<AccountAgentData>  $working
     */
    public function __construct(
        public readonly string $line,
        #[DataCollectionOf(AccountAgentData::class)]
        public readonly array $working,
    ) {}

    /**
     * The agents on one account, of which some are at work.
     *
     * @param  int  $count
     * @param  Collection<int, Agent>  $working
     * @return self
     */
    public static function ofAgents(int $count, Collection $working): self
    {
        return self::from([
            'line' => self::lineOf($count, $working->count()),
            'working' => $working->values()->all(),
        ]);
    }

    /**
     * How many agents the account has and how many of them are at work.
     */
    private static function lineOf(int $count, int $workingCount): string
    {
        if ($count === 0) {
            return __('agents.accounts.no_agents');
        }

        return trans_choice('agents.accounts.agents', $workingCount, ['all' => $count]);
    }
}
