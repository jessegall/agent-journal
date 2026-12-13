<?php

declare(strict_types=1);

namespace Domain\Instructions\Events;

/**
 * A piece of instructions was created.
 */
final readonly class UserInstructionCreated implements UserInstructionEvent
{
    public function __construct(public string $userInstructionId) {}
}
