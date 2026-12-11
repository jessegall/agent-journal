<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Data;

use Spatie\LaravelData\Data;

/**
 * A change to the actor's membership of an inbox: whether the actor hides the inbox from its open chats.
 */
final class UpdateInboxMemberData extends Data
{
    public function __construct(
        public readonly bool $isHidden,
    ) {}
}
