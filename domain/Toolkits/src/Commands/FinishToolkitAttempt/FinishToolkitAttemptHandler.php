<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\FinishToolkitAttempt;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Catalogue\InstalledCatalogueReader;
use Domain\Toolkits\Commands\Concerns\HandsBuildToImages;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Support\AgentProgramReader;

#[Handles(FinishToolkitAttemptCommand::class)]
final readonly class FinishToolkitAttemptHandler extends CommandHandler
{
    use HandsBuildToImages;

    public function __construct(private InstalledCatalogueReader $catalogue, private AgentProgramReader $agents) {}

    /**
     * Ends the attempt while the worker holds it, and hands the outcome to the images whose Build waits for it; from
     * anyone else it changes nothing. A build that was cut off and queued again is left for the recovery round.
     *
     * @param  FinishToolkitAttemptCommand  $command
     * @param  ToolkitBuild  $build
     * @return ToolkitBuild
     */
    public function handle(FinishToolkitAttemptCommand $command, ToolkitBuild $build): ToolkitBuild
    {
        $held = $build->attemptHeldBy($command->worker, $command->attemptNumber, $this->catalogue->digest());

        foreach ($held as $attempt) {
            $build->finish($attempt, $command->end);

            $this->handOver($build, $this->agents);
        }

        return $build;
    }
}
