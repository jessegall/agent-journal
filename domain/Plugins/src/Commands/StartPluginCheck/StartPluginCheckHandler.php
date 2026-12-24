<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\StartPluginCheck;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Support\CheckStarter;

/**
 * Starts the check when an owner asks.
 */
#[Handles(StartPluginCheckCommand::class)]
final readonly class StartPluginCheckHandler extends CommandHandler
{
    public function __construct(private CheckStarter $starter) {}

    /**
     * Puts the check in the line, for the changes or for the whole project.
     */
    public function handle(StartPluginCheckCommand $command, Actor $actor): PluginCheckRun
    {
        return $this->starter->start($command->pluginId, $command->projectId, $actor, $command->reach);
    }
}
