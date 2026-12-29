<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts;

use App\Engine\Domains\Concerns\AccessesResources;
use App\Engine\Domains\ModelQuery;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Resources\AccountResource;
use Illuminate\Container\Attributes\Scoped;

/**
 * The finds of the accounts for the domains.
 */
#[Scoped]
final readonly class AccountsApi implements Contracts\AccountsApi
{
    /**
     * @use AccessesResources<Account, AccountResource, AccountFilters>
     */
    use AccessesResources;

    /**
     * Every account.
     *
     * @return ModelQuery<Account>
     */
    private function records(): ModelQuery
    {
        return Account::query();
    }

    /**
     * {@inheritDoc}
     */
    private function unfiltered(): AccountFilters
    {
        return AccountFilters::all();
    }
}
