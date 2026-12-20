<?php

declare(strict_types=1);

namespace Domain\Instructions\Events;

/**
 * An actor started an instruction that nobody else sees yet.
 */
final readonly class UserInstructionDrafted implements UserInstructionEvent
{
    public function __construct(public string $userInstructionId) {}
}
