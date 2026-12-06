<?php

declare(strict_types=1);

namespace App\Http\Pages\Accounts\Resolvers;

use App\Http\Pages\Resolver;
use App\Http\Requests\Profiles\AccountPageRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The account the address signs in again, which the add-account sign-in opens on.
 *
 * @extends Resolver<string>
 */
#[Scoped]
final class AccountRenewedResolver extends Resolver
{
    public function __construct(private readonly AccountPageRequest $request) {}

    protected function resolveValue(): string
    {
        return $this->request->targetId();
    }
}
