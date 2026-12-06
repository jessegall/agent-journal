<?php

declare(strict_types=1);

namespace App\Http\Pages\Accounts\Resolvers;

use App\Accounts\AccountList;
use App\Accounts\Data\AccountListData;
use App\Http\Pages\Resolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * What the add-account sign-in offers: each driver's ways in and the accounts already there.
 *
 * @extends Resolver<AccountListData>
 */
#[Scoped]
final class AccountAddFormResolver extends Resolver
{
    public function __construct(private readonly AccountList $accounts) {}

    protected function resolveValue(): AccountListData
    {
        return $this->accounts->addForm();
    }
}
