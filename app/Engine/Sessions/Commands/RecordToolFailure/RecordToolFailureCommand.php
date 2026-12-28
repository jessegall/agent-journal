<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\RecordToolFailure;

use App\Engine\Bus\Attributes\ChangesOwnRows;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Drivers\Dto\ToolFailure;
use App\Engine\Sessions\Models\DriverRun;

/**
 * Records that a tool of a run failed, as its driver reported while it worked.
 *
 * @extends Command<DriverRun>
 */
#[ChangesOwnRows]
#[InternalCommand]
final readonly class RecordToolFailureCommand extends Command
{
    public function __construct(
        #[Target(DriverRun::class)]
        public string $runId,
        public ToolFailure $failure,
    ) {}
}
