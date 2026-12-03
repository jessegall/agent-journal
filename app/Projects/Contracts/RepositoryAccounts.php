<?php

declare(strict_types=1);

namespace App\Projects\Contracts;

use App\Actors\ActorReference;
use App\Projects\Data\RepositoryAccountData;

/**
 * Whether an owner has an account connected that the journal reads repositories with, such as GitHub, and where to
 * connect one. Core answers that none is connected; the Integrations domain answers while it runs.
 */
interface RepositoryAccounts
{
    public function github(ActorReference $owner): RepositoryAccountData;
}
