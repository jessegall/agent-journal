<?php

declare(strict_types=1);

namespace App\Http\Pages\Accounts\Resolvers;

use App\Accounts\AccountList;
use App\Accounts\Data\AccountListData;
use App\Http\Pages\Resolver;
use App\Http\Requests\Profiles\AccountsRequest;
use Spatie\LaravelData\Optional;

/**
 * @extends Resolver<AccountListData|Optional>
 */
final class AccountAddFormResolver extends Resolver
{
    public function __construct(private readonly AccountsRequest $request, private readonly AccountList $accounts) {}

    public function resolve(): AccountListData|Optional
    {
        if (! $this->request->isAdding()) {
            return Optional::create();
        }

        return $this->accounts->addForm();
    }
}
