<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Resolvers;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Core\Agents\Data\AccountAgentsData;
use Domain\Core\Agents\Data\AccountCardData;
use Domain\Core\Agents\Data\AccountSharingData;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\AccountAudienceLine;
use Illuminate\Support\Collection;
use Override;

/**
 * The card of every account, the one added first on top.
 *
 * @implements PageResolver<list<AccountCardData>>
 */
#[ReadsWholeTable(
    'it counts the agents of every account that can still work, by their runs and the last message of their work',
    ['agents', 'driver_runs', 'messages'],
)]
final readonly class AccountCardsResolver implements PageResolver
{
    public function __construct(
        private DriverRegistry $drivers,
        private CurrentActor $current,
        private UserReader $users,
    ) {}

    /**
     * {@inheritDoc}
     *
     * @return list<AccountCardData>
     */
    #[Override]
    public function resolve(): array
    {
        $agentCounts = Agent::query()->listed()->ableToWork()->countedByAccount()->pluck('agent_count', 'account_id');
        $working = Agent::query()->listed()->working()->get()->groupBy('account_id');
        $cards = [];

        $viewer = $this->current->actor();

        $userNames = new Collection($this->users->all())
            ->mapWithKeys(static fn (Actor $user): array => [$user->actorId() => $user->name()])
            ->all();

        $accounts = Account::query()->allowedFor($viewer->actorId())->newestFirst()->get();

        foreach ($accounts->reverse() as $account) {
            $count = (int) $agentCounts->get($account->id, 0);
            $agents = AccountAgentsData::ofAgents($count, $working->get($account->id, new Collection()));

            $cards[] = $this->cardOf($account, $agents, $viewer, $userNames);
        }

        return $cards;
    }

    /**
     * The card of the account with the agents on it, and the mark of its provider's driver.
     *
     * @param  Account  $account
     * @param  AccountAgentsData  $agents
     * @param  Actor  $viewer
     * @param  array<string, string>  $userNames
     * @return AccountCardData
     */
    private function cardOf(
        Account $account,
        AccountAgentsData $agents,
        Actor $viewer,
        array $userNames,
    ): AccountCardData {
        $mark = $this->drivers->markOf($account->provider->agentDriver());
        $audience = AccountAudienceLine::of($account, $viewer, $userNames);
        $isOwn = $account->isOwnedBy($viewer);

        $sharing = Option::when(
            $isOwn && ! $account->isLocal(),
            static fn (): AccountSharingData => AccountSharingReader::forAccount($account, $userNames),
        );

        return AccountCardData::fromAccount(
            $account,
            $mark,
            $agents,
            $audience,
            $isOwn,
            $sharing,
        );
    }
}
