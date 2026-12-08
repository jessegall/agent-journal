<?php

declare(strict_types=1);

namespace App\Http\Pages\Accounts\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Http\Requests\Profiles\AccountsRequest;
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
