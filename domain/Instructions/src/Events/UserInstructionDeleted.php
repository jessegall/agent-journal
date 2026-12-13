<?php

declare(strict_types=1);

namespace Domain\Instructions\Events;

/**
 * A piece of instructions was deleted.
 */
final readonly class UserInstructionDeleted implements UserInstructionEvent
{
    public function __construct(public string $userInstructionId) {}
}
