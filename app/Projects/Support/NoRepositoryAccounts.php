<?php

declare(strict_types=1);

namespace App\Projects\Support;

use App\Actors\ActorReference;
use App\Projects\Contracts\RepositoryAccounts;
use App\Projects\Data\RepositoryAccountData;

/**
 * The answer while no domain connects repository accounts: none is connected and there is nowhere to connect one.
 */
final readonly class NoRepositoryAccounts implements RepositoryAccounts
{
    public function github(ActorReference $owner): RepositoryAccountData
    {
        return RepositoryAccountData::unconnected();
    }
}
