<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\ResumeToolkitBuild;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Commands\Concerns\HandsBuildToImages;
use Domain\Toolkits\Jobs\RunToolkitBuild;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Support\AgentProgramReader;
use Generator;
use Psr\Log\LoggerInterface;

#[Handles(ResumeToolkitBuildCommand::class)]
final readonly class ResumeToolkitBuildHandler extends CommandHandler
{
    use HandsBuildToImages;

    public function __construct(private AgentProgramReader $agents, private LoggerInterface $log) {}

    /**
     * Gives the build a worker job when it waits for a worker after this.
     *
     * @param  ResumeToolkitBuildCommand  $command
     * @param  ToolkitBuild  $build
     * @return Generator<int, RunToolkitBuild, mixed, ToolkitBuild>
     */
    public function handle(ResumeToolkitBuildCommand $command, ToolkitBuild $build): Generator
    {
        $wasInWork = $build->active_attempt->isDefined();
        $isQueued = $build->resume();

        if ($wasInWork && $build->active_attempt->isEmpty()) {
            $this->log->warning("The build {$build->id} was cut off, as its worker is gone.");

            $this->handOver($build, $this->agents);
        }

        if ($isQueued) {
            yield new RunToolkitBuild($command->buildId, $build->version);
        }

        return $build;
    }
}
