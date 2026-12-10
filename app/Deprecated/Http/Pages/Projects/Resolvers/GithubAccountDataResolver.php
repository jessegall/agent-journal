<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Projects\Resolvers;

use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Projects\Contracts\RepositoryAccountSource;
use App\Deprecated\Projects\Data\RepositoryAccountData;
use Illuminate\Container\Attributes\Scoped;

/**
 * The owner's GitHub account as the Add project dialog's Choose a GitHub repo shows it: connected as a login, or the
 * page to connect it on.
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
        return $this->accounts->github($this->actors->actor());
    }
}
