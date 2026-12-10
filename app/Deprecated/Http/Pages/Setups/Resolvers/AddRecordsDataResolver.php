<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Setups\Resolvers;

use App\Deprecated\Accounts\AccountList;
use App\Deprecated\Accounts\Data\AccountSummaryData;
use App\Deprecated\Accounts\Models\Account;
use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Http\Resolvers\Accounts\AccountSessionUsageResolver;
use App\Deprecated\Resolvers\Accounts\AccountResolver;
use App\Deprecated\Support\Resolver\Attributes\Many;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Collection;

/**
 * The accounts already there, each with its sign-in and the agents that run on it.
 *
 * @extends PageDataResolver<list<AccountSummaryData>>
 */
#[Scoped]
final class AddRecordsDataResolver extends PageDataResolver
{
    /**
     * @param  AccountResolver<Collection<int, Account>>  $accounts
     */
    public function __construct(
        #[Many]
        private readonly AccountResolver $accounts,
        private readonly AccountList $list,
    ) {}

    /**
     * @return list<AccountSummaryData>
     */
    protected function resolveValue(): array
    {
        $accounts = array_values($this->accounts->byLabel()->resolve()->all());
        $sessions = AccountSessionUsageResolver::of(array_column($accounts, 'id'))->resolve();

        return $this->list->recordsOf($accounts, $sessions);
    }
}
