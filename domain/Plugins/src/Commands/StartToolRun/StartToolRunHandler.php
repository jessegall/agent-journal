<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\StartToolRun;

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
#[Handles(StartToolRunCommand::class)]
final readonly class StartToolRunHandler extends CommandHandler
{
    public function __construct(private CheckStarter $starter, private CheckLine $line) {}

    /**
     * Starts the check; refused in another project, and for a plugin that is off or adds no such tool.
     *
     * @param  StartToolRunCommand  $command
     * @param  ProjectPlugin  $projectPlugin
     * @param  Actor  $actor
     * @return Generator<mixed, CreateJournalProcessCommand|RunPluginCheck, mixed, PluginCheckRun>
     */
    public function handle(StartToolRunCommand $command, ProjectPlugin $projectPlugin, Actor $actor): Generator
    {
        $run = $this->starter->startByTool($projectPlugin, $actor, $command->reach);

        yield $this->line->stepFor($run);

        return $run;
    }
}
