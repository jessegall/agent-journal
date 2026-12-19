<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\MoveClasses;

use Tests\Fixtures\RefactorTools\MoveClasses\Lockers\Contracts\LockersApi;

/**
 * A room with lockers.
 */
final readonly class LockerRoom
{
    public function __construct(public LockersApi $lockers) {}
}
