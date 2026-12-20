<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\RecordToolkitAttempt;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Toolkits\Dto\AttemptObservation;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Resources\ToolkitBuildResource;

/**
 * Takes in what a build worker reports about its attempt: its claim, a step or check it finished, or how it ended.
 *
 * @extends Command<ToolkitBuildResource>
 */
#[InternalCommand]
final readonly class RecordToolkitAttemptCommand extends Command
{
    public function __construct(
        #[Target(ToolkitBuild::class)]
        public string $buildId,
        public AttemptObservation $observation,
    ) {}
}
