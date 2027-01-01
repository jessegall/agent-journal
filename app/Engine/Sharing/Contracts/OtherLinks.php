<?php

declare(strict_types=1);

namespace App\Engine\Sharing\Contracts;

/**
 * Public links a domain keeps in a store of its own, which count with those of shared records.
 */
interface OtherLinks
{
    /**
     * How many of them are open.
     */
    public function openCount(): int;

    /**
     * Whether one of them opens with a key of this digest.
     */
    public function holdsKey(string $digest): bool;
}
