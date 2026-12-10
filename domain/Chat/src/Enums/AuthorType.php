<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

use App\Deprecated\Actors\ActorReference;

/**
 * Who wrote a chat entry, read from the actor recorded on it: an agent shows its driver mark, a user an initial.
 *
 * @deprecated
 */
enum AuthorType: string
{
    case Agent = 'agent';
    case User = 'user';

    public static function of(ActorReference $author): self
    {
        return self::tryFrom($author->actorType()) ?? self::User;
    }
}
