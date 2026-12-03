<?php

declare(strict_types=1);

namespace App\Accounts\Resolvers;

use App\Http\Pages\Resolver;
use App\Http\Requests\Profiles\AccountsRequest;

/**
 * The account the Accounts page chose, by its id, or none.
 *
 * @extends Resolver<string|null>
 */
final class ChosenAccountResolver extends Resolver
{
    public function __construct(private readonly AccountsRequest $request) {}

    public function resolve(): string|null
    {
        return $this->request->account();
    }
}
