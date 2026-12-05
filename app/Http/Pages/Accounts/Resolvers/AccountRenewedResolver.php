<?php

declare(strict_types=1);

namespace App\Http\Pages\Accounts\Resolvers;

use App\Http\Pages\Resolver;
use App\Http\Requests\Profiles\AccountPageRequest;

/**
 * The account the address signs in again, which the add-account sign-in opens on.
 *
 * @extends Resolver<string>
 */
final class AccountRenewedResolver extends Resolver
{
    public function __construct(private readonly AccountPageRequest $request) {}

    public function resolve(): string
    {
        return $this->request->targetId();
    }
}
