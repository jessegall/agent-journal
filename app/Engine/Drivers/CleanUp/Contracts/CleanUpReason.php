<?php

declare(strict_types=1);

namespace App\Engine\Drivers\CleanUp\Contracts;

/**
 * One thing that keeps an agent from being cleaned up, with what is behind it, such as the names of the files.
 */
interface CleanUpReason
{
    /**
     * The reason in words a user and an agent can act on.
     */
    public function text(): string;
}
