<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\LeaveCutOffRun;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Sessions\Models\DriverRun;

/**
 * Has nothing go on with a run that was cut off.
 *
 * @extends Command<null>
 */
final readonly class LeaveCutOffRunCommand extends Command
{
    public function __construct(
        #[Target(DriverRun::class)]
        public string $runId,
    ) {}
}
