<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\RecordProgramProbe;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Toolkits\Data\ProgramProbeData;
use Domain\Toolkits\Dto\BuildWorker;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Resources\ToolkitBuildResource;

/**
 * Keeps the check a worker's attempt made of one program.
 *
 * @extends Command<ToolkitBuildResource>
 */
#[InternalCommand]
final readonly class RecordProgramProbeCommand extends Command
{
    public function __construct(
        #[Target(ToolkitBuild::class)]
        public string $buildId,
        public int $attemptNumber,
        public BuildWorker $worker,
        public ProgramProbeData $probe,
    ) {}
}
