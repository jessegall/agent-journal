<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups\Resolvers;

use App\Accounts\AccountList;
use App\Accounts\Data\AccountSummaryData;
use App\Accounts\Models\Account;
use App\Http\Pages\PageDataResolver;
use App\Http\Resolvers\Accounts\AccountSessionUsageResolver;
use App\Resolvers\Accounts\AccountResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use Illuminate\Container\Attributes\Scoped as ContainerScoped;
use Illuminate\Database\Eloquent\Collection;

/**
 * The accounts already there, each with its sign-in and the agents that run on it.
 *
 * @extends PageDataResolver<list<AccountSummaryData>>
 */
#[ContainerScoped]
final class AddRecordsDataResolver extends PageDataResolver
{
    /**
     * @param  AccountResolver<Collection<int, Account>>  $accounts
     */
    public function __construct(
        #[Many, Scoped(AccountResolver::BY_LABEL)]
        private readonly AccountResolver $accounts,
        private readonly AccountList $list,
    ) {}

    /**
     * @return list<AccountSummaryData>
     */
    protected function resolveValue(): array
    {
        $accounts = array_values($this->accounts->resolve()->all());
        $sessions = AccountSessionUsageResolver::of(array_column($accounts, 'id'))->resolve();

        return $this->list->recordsOf($accounts, $sessions);
    }
}
