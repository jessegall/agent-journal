<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Contracts;

use App\Engine\Actors\Contracts\Actor;

/**
 * A source whose files hold texts the journal ships, which reach an agent after an update also while the changes of users
 * wait to be published.
 */
interface ShippedFileSource extends AgentFileSource
{
    /**
     * The files of the agent's version in use with only the shipped texts as they are now; none without a version in use.
     *
     * @param  Actor  $agent
     * @return iterable<AgentFile>
     */
    public function filesAfterUpdate(Actor $agent): iterable;
}
