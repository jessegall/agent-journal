<?php

declare(strict_types=1);

namespace Domain\Projects\Contracts;

use App\Engine\Actors\Contracts\Actor;
use Domain\Projects\Data\RepositoryChoicesData;

/**
 * Lists repositories a new project can be cloned from, such as those the accounts of a user read.
 */
interface RepositoryListSource
{
    /**
     * The repositories the user can choose from, the last changed first within each account, and why an account could
     * not list its own.
     */
    public function repositoriesFor(Actor $user): RepositoryChoicesData;

    /**
     * The broadcasts after which a list of the user that was still read is there.
     *
     * @param  Actor  $user
     * @return list<string>
     */
    public function eventsFor(Actor $user): array;
}
