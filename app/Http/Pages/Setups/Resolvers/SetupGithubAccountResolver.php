<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups\Resolvers;

use App\Actors\Contracts\CurrentActor;
use App\Http\Pages\Resolver;
use App\Projects\Contracts\RepositoryAccounts;
use App\Projects\Data\RepositoryAccountData;

/**
 * The owner's GitHub account as a setup step shows it: connected as a login, or the ways to connect it, with no link
 * out of the setup.
 *
 * @extends Resolver<RepositoryAccountData>
 */
final class SetupGithubAccountResolver extends Resolver
{
    public function __construct(private readonly RepositoryAccounts $accounts, private readonly CurrentActor $actors) {}

    public function resolve(): RepositoryAccountData
    {
        return $this->accounts->github($this->actors->actor())->withoutConnectPage();
    }
}
