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

    /**
     * The audiences a user can share a record with, by name.
     *
     * @return list<Audience>
     */
    public function offered(): array;

    /**
     * The names of the audiences this source knows, by the id of each.
     *
     * @param  list<Audience>  $audiences
     * @return array<string, string>
     */
    public function namesOf(array $audiences): array;
}
