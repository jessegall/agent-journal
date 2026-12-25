<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Contracts;

/**
 * A service that deletes an account nobody used for a while.
 */
interface IdleAccountEnder
{
    /**
     * After how many days without use it deletes one.
     */
    public function idleDays(): int;
}
