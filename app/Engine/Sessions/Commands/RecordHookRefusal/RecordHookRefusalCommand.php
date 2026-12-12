<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\RecordHookRefusal;

use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Models\DriverRunHookCall;

/**
 * Records that the journal refused a hook call of the driver run, and why.
 */
final readonly class RecordHookRefusalCommand extends Command
{
    public function __construct(
        #[Target(DriverRun::class)]
        public string $runId,
        #[Child(DriverRunHookCall::class)]
        public string $hookCallId,
        public string $reason,
    ) {}
}
