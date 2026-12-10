<?php

declare(strict_types=1);

namespace Domain\Chat\Dtos\Support;

use App\Deprecated\Actors\ActorReference;

/**
 * The chats of one actor a caller asks for: the actor, and the words their labels must hold for a search.
 *
 * @deprecated
 */
final readonly class ActorChatSelection
{
    public function __construct(
        public ActorReference $actor,
        public string $search = '',
    ) {}
}
