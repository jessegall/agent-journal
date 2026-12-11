<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups;

use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Resources\AccountResource;
use App\Http\Pages\Contracts\PageResolver;

/**
 * The accounts the journal holds, as they are sent out.
 *
 * @implements PageResolver<list<AccountResource>>
 */
final readonly class ConnectedAccountsResolver implements PageResolver
{
    /**
     * Every account the journal holds.
     *
     * @return list<AccountResource>
     */
    public function resolve(): array
    {
        $accounts = Account::query()->get()->map->asResource();

        return array_values($accounts->all());
    }
}
