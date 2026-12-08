<?php

declare(strict_types=1);

namespace App\Http\Pages\Projects\Resolvers;

use App\Actors\Contracts\CurrentActor;
use App\Http\Pages\PageDataResolver;
use App\Projects\Contracts\RepositoryAccountSource;
use App\Projects\Data\RepositoryAccountData;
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
