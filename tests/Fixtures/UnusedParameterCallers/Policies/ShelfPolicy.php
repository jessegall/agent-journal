<?php

declare(strict_types=1);

namespace Tests\Fixtures\UnusedParameterCallers\Policies;

/**
 * A policy that lets every actor read a shelf.
 */
final class ShelfPolicy
{
    public function read(object $actor, object $shelf): bool
    {
        return true;
    }
}
