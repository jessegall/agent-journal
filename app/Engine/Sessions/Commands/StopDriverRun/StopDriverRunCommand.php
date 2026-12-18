<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\StopDriverRun;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Sessions\Models\DriverRun;

/**
 * Requests that a run's program stop its turn at its next hook call.
 *
 * @extends Command<null>
 */
final readonly class StopDriverRunCommand extends Command
{
    public function __construct(
        #[Target(DriverRun::class)]
        public string $runId,
    ) {}
}
