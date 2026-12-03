<?php

declare(strict_types=1);

namespace App\Http\Pages\Accounts\Resolvers;

use App\Http\Pages\Resolver;
use App\Http\Requests\Profiles\AccountsRequest;

/**
 * Where the Accounts page sends the owner back to once an account is added, or nowhere.
 *
 * @extends Resolver<string|null>
 */
final class AccountsBackResolver extends Resolver
{
    public function __construct(private readonly AccountsRequest $request) {}

    public function resolve(): string|null
    {
        return $this->request->back();
    }
}
