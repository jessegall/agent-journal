<?php

declare(strict_types=1);

namespace Domain\Machines\Events;

/**
 * The journal verified and keeps a release of the machine program.
 */
final readonly class MachineProgramKept implements MachineProgramEvent
{
    public function __construct(public string $version) {}
}
