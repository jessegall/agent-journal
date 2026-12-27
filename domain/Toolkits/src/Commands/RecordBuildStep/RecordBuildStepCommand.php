<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\RecordBuildStep;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Toolkits\Data\RecordAttemptStepData;
use Domain\Toolkits\Dto\BuildWorker;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Resources\ToolkitBuildResource;

/**
 * Keeps an install step that a worker's attempt finished.
 *
 * @extends Command<ToolkitBuildResource>
 */
#[InternalCommand]
final readonly class RecordBuildStepCommand extends Command
{
    public function __construct(
        #[Target(ToolkitBuild::class)]
        public string $buildId,
        public int $attemptNumber,
        public BuildWorker $worker,
        public RecordAttemptStepData $step,
    ) {}
}
