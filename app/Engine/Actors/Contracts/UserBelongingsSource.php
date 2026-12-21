<?php

declare(strict_types=1);

namespace App\Engine\Actors\Contracts;

/**
 * What a domain keeps for a user alone, which goes to the owner who deletes them.
 */
interface UserBelongingsSource
{
    /**
     * What each of the users has, such as "2 chats", by the id of the user; a user who has nothing is left out.
     *
     * @param  list<string>  $userIds
     * @return array<string, string>
     */
    public function belongingsOf(array $userIds): array;
}
