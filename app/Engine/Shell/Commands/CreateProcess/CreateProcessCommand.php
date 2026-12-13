<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\CreateProcess;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Drivers\ShellCall;
use App\Engine\Sessions\Models\DriverRun;

/**
 * Records a shell command an agent starts in a driver run.
 */
final readonly class CreateProcessCommand extends Command
{
    public function __construct(
        #[Target(Actor::class)]
        public string $actorId,
        #[Target(DriverRun::class)]
        public string $runId,
        public ShellCall $call,
    ) {}
}
