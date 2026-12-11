<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\StopDriverRun;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Sessions\Models\DriverRun;

/**
 * Asks a run's program to stop its turn at its next hook call.
 */
final readonly class StopDriverRunCommand extends Command
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        #[Target(DriverRun::class)]
        public string $runId,
    ) {}
}
