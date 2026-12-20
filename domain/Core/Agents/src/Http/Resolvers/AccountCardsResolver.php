<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Resolvers;

use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Core\Agents\Data\AccountCardData;
use Override;

/**
 * The card of every account, the one added first on top.
 *
 * @implements PageResolver<list<AccountCardData>>
 */
final readonly class AccountCardsResolver implements PageResolver
{
    public function __construct(private DriverRegistry $drivers) {}

    /**
     * {@inheritDoc}
     *
     * @return list<AccountCardData>
     */
    #[Override]
    public function resolve(): array
    {
        return Account::query()->newestFirst()->get()->reverse()->map($this->cardOf(?))->values()->all();
    }

    /**
     * The card of the account, with the mark of its provider's driver.
     */
    private function cardOf(Account $account): AccountCardData
    {
        $mark = $this->drivers->markOf($account->provider->agentDriver());

        return AccountCardData::ofAccount($account, $mark);
    }
}
