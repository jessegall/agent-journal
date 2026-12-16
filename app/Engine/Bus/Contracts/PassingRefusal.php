<?php

declare(strict_types=1);

namespace App\Engine\Bus\Contracts;

/**
 * A refusal that lifts by itself after a while, such as a folder still being prepared: what it refused is tried again
 * later.
 */
interface PassingRefusal
{
    /**
     * How long what it refused is tried again, in seconds; longer than what it waits for takes.
     */
    public function retryAfterSeconds(): int;
}
