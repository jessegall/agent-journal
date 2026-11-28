<?php

declare(strict_types=1);

namespace App\Bus\Contracts;

/**
 * A child command bound to the scopes it was declared under, run through the full bus.
 */
interface ChildOperation
{
    /**
     * Runs the child under its declared actor, authority, entry and origin, and answers its public reply.
     */
    public function execute(): mixed;
}
