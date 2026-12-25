<?php

declare(strict_types=1);

namespace App\Engine\Drivers\CleanUp\Contracts;

/**
 * A reason an agent cannot be cleaned up yet, with what is behind it, such as the names of the files.
 */
interface CleanUpReason
{
    /**
     * The reason in words a user and an agent can act on.
     */
    public function text(): string;
}
