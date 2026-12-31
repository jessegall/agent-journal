<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\JournalData;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The agents at work on an account, with their number in words for a card that names them in a menu.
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
     * The agents at work on one account.
     *
     * @param  Collection<int, Agent>  $working
     * @return self
     */
    public static function ofWorking(Collection $working): self
    {
        return self::from([
            'line' => trans_choice('agents.accounts.at_work', $working->count()),
            'working' => $working->values()->all(),
        ]);
    }
}
