<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts;

use App\Engine\Drivers\Accounts\Contracts\AccountContract;
use App\Engine\Drivers\Accounts\Data\UsageLimitData;
use App\Engine\Options\Option;

/**
 * Chooses the account an agent starts on among those that work where it starts.
 */
final readonly class AccountChooser
{
    /**
     * The first account with usage left, going through the providers in their order; without one the first of all, on
     * which the agent waits. None when no provider has an account.
     *
     * @param  list<list<AccountContract>>  $accounts  the accounts of each provider, the preferred provider first
     * @return Option<AccountContract>
     */
    public function chosen(array $accounts): Option
    {
        $all = array_merge(...$accounts);
        $withUsageLeft = array_find($all, $this->hasUsageLeft(...));

        return Option::fromValue($withUsageLeft ?? array_first($all));
    }

    /**
     * Whether no limit of the account is used up.
     */
    public function hasUsageLeft(AccountContract $account): bool
    {
        return ! array_any(
            $account->usageLimits,
            static fn (UsageLimitData $limit): bool => $limit->isUsedUp() && ! $limit->isOver(),
        );
    }
}
