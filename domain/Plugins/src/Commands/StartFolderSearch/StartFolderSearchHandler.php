<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\StartFolderSearch;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Shell\Commands\CreateJournalProcess\CreateJournalProcessCommand;
use Domain\Plugins\Jobs\RunPluginCheck;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Support\CheckLine;
use Generator;

/**
 * Records the run and puts it in the line once the record is committed.
 */
#[Handles(StartFolderSearchCommand::class)]
final readonly class StartFolderSearchHandler extends CommandHandler
{
    public function __construct(private CheckLine $line) {}

    /**
     * Queues the search under the grant the project has now.
     *
     * @param  StartFolderSearchCommand  $command
     * @param  Plugin  $plugin
     * @return Generator<int, CreateJournalProcessCommand|RunPluginCheck, mixed, PluginCheckRun>
     */
    public function handle(StartFolderSearchCommand $command, Plugin $plugin): Generator
    {
        $choice = $plugin->projectPlugins()->switchedOn()->forProject($command->projectId)->firstOrFail();

        $run = $choice->searchFolders();

        yield $this->line->stepFor($run);

        return $run;
    }
}
