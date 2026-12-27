<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\SearchFoldersAgain;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Shell\Commands\CreateJournalProcess\CreateJournalProcessCommand;
use Domain\Plugins\Jobs\RunPluginCheck;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Support\CheckLine;
use Generator;

#[Handles(SearchFoldersAgainCommand::class)]
final readonly class SearchFoldersAgainHandler extends CommandHandler
{
    public function __construct(private CheckLine $line) {}

    /**
     * Queues the search under the grant the project has now, unless one is under way.
     *
     * @param  SearchFoldersAgainCommand  $command
     * @param  Actor  $actor
     * @param  Plugin  $plugin
     * @return Generator<int, CreateJournalProcessCommand|RunPluginCheck, mixed, PluginCheckRun>
     */
    public function handle(SearchFoldersAgainCommand $command, Actor $actor, Plugin $plugin): Generator
    {
        $choice = $plugin->projectPlugins()->switchedOn()->forProject($command->projectId)->firstOrFail();

        $run = $choice->searchFoldersFor($actor);

        if ($run->wasRecentlyCreated) {
            yield $this->line->stepFor($run);
        }

        return $run;
    }
}
