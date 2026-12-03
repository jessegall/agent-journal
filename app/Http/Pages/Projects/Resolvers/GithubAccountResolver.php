<?php

declare(strict_types=1);

namespace App\Http\Pages\Projects\Resolvers;

use App\Actors\Contracts\CurrentActor;
use App\Http\Pages\Resolver;
use App\Projects\Contracts\RepositoryAccounts;
use App\Projects\Data\RepositoryAccountData;

/**
 * The owner's GitHub account as the Add project dialog's Choose a GitHub repo shows it: connected as a login, or the
 * page to connect it on.
 *
 * @extends Resolver<RepositoryAccountData>
 */
final class GithubAccountResolver extends Resolver
{
    public function __construct(private readonly RepositoryAccounts $accounts, private readonly CurrentActor $actors) {}

    public function resolve(): RepositoryAccountData
    {
        return $this->accounts->github($this->actors->actor());
    }
}
