<?php

declare(strict_types=1);

namespace App\Engine\Actors\Contracts;

use App\Engine\Options\Option;

/**
 * Tells which user an actor that is no user itself works for.
 */
interface ActorUserSource
{
    /**
     * The actor id of the user the actor works for; none for an actor this source does not know or that works for nobody.
     *
     * @param  string  $actorId
     * @return Option<string>
     */
    public function userIdOf(string $actorId): Option;

    /**
     * The user each of the actors works for, by the actor's id; one this source does not know is left out.
     *
     * @param  list<string>  $actorIds
     * @return array<string, string>
     */
    public function userIdsOf(array $actorIds): array;

    /**
     * The actor ids of all that work for the user.
     *
     * @param  string  $userId
     * @return list<string>
     */
    public function actorIdsOf(string $userId): array;

    /**
     * The supplied actor ids that work for the user.
     *
     * @param  string  $userId
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    public function actorIdsUnder(string $userId, array $actorIds): array;
}
