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
     * The first account that can take a turn, going through the providers in their order; without one the first whose
     * sign-in is not refused, on which the agent waits, or else the first of all. None when no provider has an account.
     *
     * @param  list<list<AccountContract>>  $accounts  the accounts of each provider, the preferred provider first
     * @return Option<AccountContract>
     */
    public function chosen(array $accounts): Option
    {
        $all = array_merge(...$accounts);
        $usable = array_find($all, $this->canTakeTurn(...)) ?? array_find($all, self::isSignedIn(...));

        return Option::fromValue($usable ?? array_first($all));
    }

    /**
     * Whether a turn can run on the account now: its sign-in is not refused and it has usage left.
     */
    public function canTakeTurn(AccountContract $account): bool
    {
        return self::isSignedIn($account) && $this->hasUsageLeft($account);
    }

    /**
     * Whether no limit of the account is used up.
     */
    public function hasUsageLeft(AccountContract $account): bool
    {
        return ! array_any(
            $account->usageLimits,
            static fn (UsageLimitData $limit): bool => $limit->stillBlocks(),
        );
    }

    /**
     * Whether the provider has not refused the sign-in of the account.
     */
    private static function isSignedIn(AccountContract $account): bool
    {
        return $account->signInRefusedAt->isEmpty();
    }
}
