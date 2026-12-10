<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Accounts\Resolvers;

use App\Deprecated\Accounts\AccountList;
use App\Deprecated\Accounts\Data\AccountListData;
use App\Deprecated\Accounts\Models\Account;
use App\Deprecated\Accounts\Models\SignInAttempt;
use App\Deprecated\Drivers\DriverService;
use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Http\Resolvers\Accounts\AccountSessionUsageResolver;
use App\Deprecated\Resolvers\Accounts\AccountResolver;
use App\Deprecated\Resolvers\Accounts\SignInAttemptResolver;
use App\Deprecated\Support\Resolver\Attributes\Many;
use Illuminate\Container\Attributes\Scoped as ContainerScoped;
use Illuminate\Database\Eloquent\Collection;

/**
 * What the add-account sign-in offers: each driver's ways in and the accounts already there.
 *
 * @extends PageDataResolver<AccountListData>
 */
#[ContainerScoped]
final class AccountAddFormDataResolver extends PageDataResolver
{
    /**
     * @param  AccountResolver<Collection<int, Account>>  $accounts
     * @param  SignInAttemptResolver<Collection<int, SignInAttempt>>  $attempts
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many]
        private readonly AccountResolver $accounts,

        #[Many]
        private readonly SignInAttemptResolver $attempts,

        // ----------[ Dependencies ]----------

        private readonly AccountList $list,
        private readonly DriverService $drivers,

    ) {}

    protected function resolveValue(): AccountListData
    {
        $accounts = array_values($this->accounts->byLabel()->resolve()->all());
        $attempts = array_values($this->attempts->shownNow()->resolve()->all());
        $accountIds = array_column($accounts, 'id');
        $sessions = AccountSessionUsageResolver::of($accountIds)->resolve();

        return AccountListData::from([
            'records' => $this->list->recordsOf($accounts, $sessions),
            'attempts' => $attempts,
            'methods' => $this->drivers->containerDrivers(),
        ]);
    }
}
