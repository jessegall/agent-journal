<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Accounts\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Http\Requests\Profiles\AccountPageRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The account the address signs in again, which the add-account sign-in opens on.
 *
 * @extends PageDataResolver<string>
 */
#[Scoped]
final class AccountRenewedDataResolver extends PageDataResolver
{
    public function __construct(private readonly AccountPageRequest $request) {}

    protected function resolveValue(): string
    {
        return $this->request->targetId();
    }
}
