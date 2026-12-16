<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\RecordToolkitAttempt;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Catalog\InstalledToolkitCatalog;
use Domain\Toolkits\Dto\AttemptObservation;
use Domain\Toolkits\Models\ToolkitBuild;

#[Handles(RecordToolkitAttemptCommand::class)]
final readonly class RecordToolkitAttemptHandler extends CommandHandler
{
    public function __construct(private InstalledToolkitCatalog $catalog) {}

    /**
     * Records the worker's report on the build under the release installed now.
     */
    public function handle(ToolkitBuild $build, AttemptObservation $observation): ToolkitBuild
    {
        $build->record($observation, $this->catalog->digest());

        return $build;
    }
}
