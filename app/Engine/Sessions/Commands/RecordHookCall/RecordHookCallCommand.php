<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\RecordHookCall;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Drivers\HookCall;
use App\Engine\Sessions\Models\DriverRun;

/**
 * Records one hook call of a run.
 */
final readonly class RecordHookCallCommand extends Command
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        #[Target(DriverRun::class)]
        public string $runId,
        public HookCall $call,
    ) {}
}
