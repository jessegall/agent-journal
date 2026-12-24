<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\StartToolCheck;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Shell\Commands\CreateJournalProcess\CreateJournalProcessCommand;
use Domain\Plugins\Jobs\RunPluginCheck;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Support\CheckLine;
use Domain\Plugins\Support\CheckStarter;
use Generator;

/**
 * Starts the check an agent wants by a tool of the plugin.
 */
#[Handles(StartToolCheckCommand::class)]
final readonly class StartToolCheckHandler extends CommandHandler
{
    public function __construct(private CheckStarter $starter, private CheckLine $line) {}

    /**
     * Starts the check; refused in another project, and for a plugin that is off or adds no such tool.
     *
     * @return Generator<mixed, CreateJournalProcessCommand|RunPluginCheck, mixed, PluginCheckRun>
     */
    public function handle(StartToolCheckCommand $command, ProjectPlugin $plugin, Actor $actor): Generator
    {
        $run = $this->starter->startByTool($plugin, $actor, $command->reach);

        yield $this->line->stepFor($run);

        return $run;
    }
}
