<?php

declare(strict_types=1);

namespace App\Http\Pages\Accounts\Resolvers;

use App\Accounts\AccountList;
use App\Accounts\Data\AccountListData;
use App\Accounts\Models\Account;
use App\Accounts\Models\SignInAttempt;
use App\Drivers\DriverService;
use App\Http\Pages\PageDataResolver;
use App\Http\Resolvers\Accounts\AccountSessionUsageResolver;
use App\Resolvers\Accounts\AccountResolver;
use App\Resolvers\Accounts\SignInAttemptResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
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

        #[Many, Scoped(AccountResolver::BY_LABEL)]
        private readonly AccountResolver $accounts,

        #[Many, Scoped(SignInAttemptResolver::SHOWN_NOW)]
        private readonly SignInAttemptResolver $attempts,

        // ----------[ Dependencies ]----------

        private readonly AccountList $list,
        private readonly DriverService $drivers,

    ) {}

    protected function resolveValue(): AccountListData
    {
        $accounts = array_values($this->accounts->resolve()->all());
        $attempts = array_values($this->attempts->resolve()->all());
        $accountIds = array_column($accounts, 'id');
        $sessions = AccountSessionUsageResolver::of($accountIds)->resolve();

        return AccountListData::from([
            'records' => $this->list->recordsOf($accounts, $sessions),
            'attempts' => $attempts,
            'methods' => $this->drivers->containerDrivers(),
        ]);
    }
}
