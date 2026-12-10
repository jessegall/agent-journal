<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Accounts\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Http\Requests\Profiles\AccountsRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * Where the Accounts page sends the owner back to once an account is added, or nowhere.
 *
 * @extends PageDataResolver<string|null>
 */
#[Scoped]
final class AccountsBackDataResolver extends PageDataResolver
{
    public function __construct(private readonly AccountsRequest $request) {}

    protected function resolveValue(): string|null
    {
        return $this->request->back();
    }
}
