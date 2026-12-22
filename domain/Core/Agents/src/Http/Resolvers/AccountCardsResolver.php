<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Http\Pages\Contracts\PageResolver;
use App\Models\User;
use Domain\Core\Agents\Data\AccountAgentsData;
use Domain\Core\Agents\Data\AccountCardData;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\AccountAudienceLine;
use Illuminate\Support\Collection;
use Override;

/**
 * The card of every account, the one added first on top.
 *
 * @implements PageResolver<list<AccountCardData>>
 */
final readonly class AccountCardsResolver implements PageResolver
{
    public function __construct(private DriverRegistry $drivers, private CurrentActor $current) {}

    /**
     * {@inheritDoc}
     *
     * @return list<AccountCardData>
     */
    #[Override]
    public function resolve(): array
    {
        $agentCounts = Agent::query()->countedByAccount()->pluck('agent_count', 'account_id');
        $working = Agent::query()->working()->get()->groupBy('account_id');
        $cards = [];

        $viewer = $this->current->actor();
        $userNames = User::query()->pluck('name', 'id')->all();
        $accounts = Account::query()->allowedFor($viewer->actorId())->newestFirst()->get();

        foreach ($accounts->reverse() as $account) {
            $agents = AccountAgentsData::ofAgents((int) $agentCounts->get($account->id, 0), $working->get($account->id, new Collection()));

            $cards[] = $this->cardOf(
                $account,
                $agents,
                AccountAudienceLine::of($account, $viewer, $userNames),
                $account->isOwnedBy($viewer),
            );
        }

        return $cards;
    }

    /**
     * The card of the account with the agents on it, and the mark of its provider's driver.
     */
    private function cardOf(Account $account, AccountAgentsData $agents, string $audience, bool $isOwn): AccountCardData
    {
        $mark = $this->drivers->markOf($account->provider->agentDriver());

        return AccountCardData::fromAccount($account, $mark, $agents, $audience, $isOwn);
    }
}
