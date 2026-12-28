<?php

declare(strict_types=1);

namespace App\Engine\Actors\Dto;

use App\Engine\Actors\Contracts\Actor;
use Override;

/**
 * An actor with the user and agents whose records it shares for a read.
 */
final readonly class ActorWithUser implements Actor
{
    /**
     * @param  Actor  $actor
     * @param  string  $userId
     * @param  list<string>  $relatedIds
     */
    public function __construct(private Actor $actor, public string $userId, public array $relatedIds) {}

    #[Override]
    public function actorId(): string
    {
        return $this->actor->actorId();
    }

    #[Override]
    public function name(): string
    {
        return $this->actor->name();
    }
}
