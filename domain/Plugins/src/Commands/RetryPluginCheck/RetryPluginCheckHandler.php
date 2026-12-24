<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\RetryPluginCheck;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Support\CheckStarter;

/**
 * Starts the ended run's check again on its project; a run that has not ended is refused.
 */
#[Handles(RetryPluginCheckCommand::class)]
final readonly class RetryPluginCheckHandler extends CommandHandler
{
    public function __construct(private CheckStarter $starter) {}

    public function handle(
        RetryPluginCheckCommand $command,
        Plugin $plugin,
        PluginCheckRun $run,
        Actor $actor,
    ): PluginCheckRun {
        if (! $run->state->isEnded()) {
            throw PluginRefused::runNotEnded();
        }

        return $this->starter->start($command->pluginId, $run->project_id, $actor, $run->reach);
    }
}
