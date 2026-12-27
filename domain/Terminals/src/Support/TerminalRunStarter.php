<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Projects\Contracts\ProjectContract;

/**
 * Starts the run of an agent whose driver works outside the journal, in a terminal or beside one.
 */
final readonly class TerminalRunStarter
{
    public function __construct(private CommandBus $commands) {}

    /**
     * The new run of the agent in its chat. The folder of an agent that works in a copy of the project is known once its
     * driver starts there.
     *
     * @param  string  $agentActorId
     * @param  string  $inboxId
     * @param  string  $tokenHash
     * @param  class-string<Driver>  $driver
     * @param  ProjectContract  $project
     * @param  bool  $isInCopy
     * @param  Option<string>  $executionHost
     * @param  Option<string>  $linkedFolder
     * @return DriverRun
     */
    public function start(
        string $agentActorId,
        string $inboxId,
        string $tokenHash,
        string $driver,
        ProjectContract $project,
        bool $isInCopy,
        Option $executionHost = new None(),
        Option $linkedFolder = new None(),
    ): DriverRun {
        $workingFolder = $linkedFolder->orElse($project->folderLocation)->filterNot(static fn (): bool => $isInCopy);

        $created = $this->commands->dispatch(new CreateDriverRunCommand(
            $agentActorId,
            $inboxId,
            $tokenHash,
            $driver,
            DriverRunType::Terminal,
            workingFolder: $workingFolder,
            executionHost: $executionHost,
        ));

        return DriverRun::query()->whereKey($created->id)->firstOrFail();
    }
}
