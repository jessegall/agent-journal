<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\RetryPluginCheck;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Shell\Commands\CreateJournalProcess\CreateJournalProcessCommand;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Jobs\RunPluginCheck;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Support\CheckLine;
use Domain\Plugins\Support\CheckStarter;
use Generator;

/**
 * Starts the ended run's check again on its project; a run that has not ended is refused.
 */
#[Handles(RetryPluginCheckCommand::class)]
final readonly class RetryPluginCheckHandler extends CommandHandler
{
    public function __construct(private CheckStarter $starter, private CheckLine $line) {}

    /**
     * Puts a new run in the line that checks the same as the ended one.
     *
     * @param  RetryPluginCheckCommand  $command
     * @param  Plugin  $plugin
     * @param  PluginCheckRun  $run
     * @param  Actor  $actor
     * @return Generator<int, CreateJournalProcessCommand|RunPluginCheck, mixed, PluginCheckRun>
     */
    public function handle(
        RetryPluginCheckCommand $command,
        Plugin $plugin,
        PluginCheckRun $run,
        Actor $actor,
    ): Generator {
        if (! $run->state->isEnded()) {
            throw PluginRefused::runNotEnded();
        }

        $again = $this->starter->start($command->pluginId, $run->project_id, $actor, $run->reach);

        yield $this->line->stepFor($again);

        return $again;
    }
}
