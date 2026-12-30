<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\ReportRunModel;

use App\Engine\Bus\Attributes\ChangesOwnRows;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Sessions\Models\DriverRun;

/**
 * Records the model a run works on, as its driver reported while it worked.
 *
 * @extends Command<DriverRun>
 */
#[ChangesOwnRows]
#[InternalCommand]
final readonly class ReportRunModelCommand extends Command
{
    public function __construct(
        #[Target(DriverRun::class)]
        public string $runId,
        public string $model,
    ) {}
}
