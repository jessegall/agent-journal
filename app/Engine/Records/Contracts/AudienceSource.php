<?php

declare(strict_types=1);

namespace App\Engine\Records\Contracts;

use App\Engine\Records\Dto\Audience;

/**
 * Tells to which audiences an actor belongs beside itself, such as the project it works in.
 */
interface AudienceSource
{
    /**
     * The audiences of the actor.
     *
     * @param  string  $actorId
     * @return list<Audience>
     */
    public function audiencesOf(string $actorId): array;
}
