<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\RecordToolkitAttempt;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\InternalCommand;
use Domain\Toolkits\Dto\AttemptObservation;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Resources\ToolkitBuildResource;

/**
 * Takes in what a build worker reports about its attempt: its claim, a step or check it finished, or how it ended.
 *
 * @extends Command<ToolkitBuildResource>
 */
final readonly class RecordToolkitAttemptCommand extends Command implements InternalCommand
{
    public function __construct(
        #[Target(ToolkitBuild::class)]
        public string $buildId,
        public AttemptObservation $observation,
    ) {}
}
