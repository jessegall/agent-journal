<?php

declare(strict_types=1);

namespace App\Engine\Records\Contracts;

use App\Engine\Records\Dto\Audience;

/**
 * Gives the audiences an actor belongs to beside itself, such as the project it works in.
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

    /**
     * The audiences a user can share a record with, by name.
     *
     * @return list<Audience>
     */
    public function offered(): array;

    /**
     * The names of the audiences, by the id of each; one that is no audience of this source is left out.
     *
     * @param  list<Audience>  $audiences
     * @return array<string, string>
     */
    public function namesOf(array $audiences): array;
}
