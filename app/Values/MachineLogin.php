<?php

declare(strict_types=1);

namespace App\Values;

/**
 * The login a start runs on when its driver runs from a machine itself: that machine's own sign-in, named by the host
 * that runs it; the journal keeps no saved account for it.
 */
final readonly class MachineLogin
{
    public function __construct(public string $hostId) {}
}
