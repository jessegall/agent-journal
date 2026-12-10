<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Setups\Resolvers;

use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Projects\Contracts\RepositoryAccountSource;
use App\Deprecated\Projects\Data\RepositoryAccountData;
use Illuminate\Container\Attributes\Scoped;

/**
 * The owner's GitHub account as a setup step shows it: connected as a login, or the ways to connect it, with no link
 * out of the setup.
 *
 * @extends PageDataResolver<RepositoryAccountData>
 */
#[Scoped]
final class GithubAccountDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly RepositoryAccountSource $accounts,
        private readonly CurrentActor $actors,
    ) {}

    protected function resolveValue(): RepositoryAccountData
    {
        return $this->accounts->github($this->actors->actor())->withoutConnectPage();
    }
}
