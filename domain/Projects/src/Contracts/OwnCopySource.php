<?php

declare(strict_types=1);

namespace Domain\Projects\Contracts;

use App\Engine\Options\Option;

/**
 * Names the copy of a project an agent has of its own outside the journal's volumes, such as one on a user's machine.
 */
interface OwnCopySource
{
    /**
     * What names the agent's own copy that nothing has set up yet; none for an agent without one.
     *
     * @param  string  $actorId
     * @return Option<string>
     */
    public function ownCopyOf(string $actorId): Option;
}
