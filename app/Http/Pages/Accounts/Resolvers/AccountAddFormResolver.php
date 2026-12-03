<?php

declare(strict_types=1);

namespace App\Http\Pages\Accounts\Resolvers;

use App\Accounts\AccountList;
use App\Accounts\Data\AccountListData;
use App\Http\Pages\Resolver;
use App\Http\Requests\Profiles\AccountsRequest;

/** @extends Resolver<AccountListData|null> */
final class AccountAddFormResolver extends Resolver
{
    public function __construct(private readonly AccountsRequest $request, private readonly AccountList $accounts) {}

    public function resolve(): AccountListData|null
    {
        if (! $this->request->isAdding()) {
            return null;
        }

        return $this->accounts->addForm();
    }
}
