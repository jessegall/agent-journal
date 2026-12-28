<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\RecordToolRefusal;

use App\Engine\Bus\Attributes\ChangesOwnRows;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Sessions\Data\ToolRefusalData;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Resources\DriverRunResource;

/**
 * Records on the run's request of a journal tool that the tool refused it, and why.
 *
 * @extends Command<DriverRunResource>
 */
#[ChangesOwnRows]
#[InternalCommand]
final readonly class RecordToolRefusalCommand extends Command
{
    public function __construct(
        #[Target(DriverRun::class)]
        public string $runId,
        public ToolRefusalData $data,
    ) {}
}
