<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\StartPluginCheck;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Shell\Commands\CreateJournalProcess\CreateJournalProcessCommand;
use Domain\Plugins\Jobs\RunPluginCheck;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Support\CheckLine;
use Domain\Plugins\Support\CheckStarter;
use Generator;

/**
 * Starts the check when an owner asks.
 */
#[Handles(StartPluginCheckCommand::class)]
final readonly class StartPluginCheckHandler extends CommandHandler
{
    public function __construct(private CheckStarter $starter, private CheckLine $line) {}

    /**
     * Puts the check in the line, for the changes or for the whole project.
     *
     * @param  StartPluginCheckCommand  $command
     * @param  Actor  $actor
     * @return Generator<int, CreateJournalProcessCommand|RunPluginCheck, mixed, PluginCheckRun>
     */
    public function handle(StartPluginCheckCommand $command, Actor $actor): Generator
    {
        $run = $this->starter->start($command->pluginId, $command->projectId, $actor, $command->reach);

        yield $this->line->stepFor($run);

        return $run;
    }
}
