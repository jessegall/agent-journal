<?php

declare(strict_types=1);

namespace App\Http\Pages\Accounts\Resolvers;

use App\Http\Pages\Resolver;
use App\Http\Requests\Profiles\AccountsRequest;

/**
 * The account the address signs in again, which the add-account sign-in opens on; none for a new account.
 *
 * @extends Resolver<string|null>
 */
final class AccountRenewalResolver extends Resolver
{
    public function __construct(private readonly AccountsRequest $request) {}

    public function resolve(): string|null
    {
        return $this->request->renewedAccount();
    }
}
