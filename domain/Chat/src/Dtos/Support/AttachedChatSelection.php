<?php

declare(strict_types=1);

namespace Domain\Chat\Dtos\Support;

use App\Deprecated\Actors\ActorReference;

/**
 * One chat a caller asks for on behalf of an actor: the actor, who must be attached to it, and the chat's inbox id.
 *
 * @deprecated
 */
final readonly class AttachedChatSelection
{
    public function __construct(
        public ActorReference $actor,
        public string $inboxId,
    ) {}
}
