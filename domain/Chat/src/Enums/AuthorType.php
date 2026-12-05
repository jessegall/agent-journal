<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

use App\Actors\ActorReference;

/**
 * Who wrote a chat entry, read from the actor recorded on it: an agent shows its driver mark, a user an initial.
 */
enum AuthorType: string
{
    case Agent = 'agent';
    case User = 'user';

    public static function of(ActorReference $author): self
    {
        if ($author->isAgent()) {
            return self::Agent;
        }

        return self::User;
    }
}
