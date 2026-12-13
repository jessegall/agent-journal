<?php

declare(strict_types=1);

namespace Domain\Instructions\Events;

/**
 * A piece of instructions was changed.
 */
final readonly class UserInstructionUpdated implements UserInstructionEvent
{
    public function __construct(public string $userInstructionId) {}
}
