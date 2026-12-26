<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\DeletePlugin;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use Domain\Plugins\Jobs\DeleteCheckMemory;
use Domain\Plugins\Jobs\DeletePluginFiles;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Support\ReviewStopper;
use Generator;

/**
 * Removes the installed plugin and schedules cleanup of its files.
 */
#[Handles(DeletePluginCommand::class)]
final readonly class DeletePluginHandler extends CommandHandler
{
    public function __construct(private ReviewStopper $stopper) {}

    /**
     * Cancels active work and removes the plugin and its records.
     *
     * @param  Plugin  $plugin
     * @param  Actor  $actor
     * @return Generator<int, StopDriverRunCommand|DeleteCheckMemory|DeletePluginFiles, mixed, null>
     */
    public function handle(Plugin $plugin, Actor $actor): Generator
    {
        foreach ($plugin->reviews()->running()->pluck('inbox_id') as $inboxId) {
            yield from $this->stopper->stopOf($inboxId);
        }

        $projects = $plugin->projectPlugins()->pluck('project_id');

        $digests = $plugin->releases()->get(['digest'])
            ->map(static fn (PluginRelease $release): string => $release->digest);

        $runs = $plugin->checkRuns()->lockForUpdate()->get(['id', 'snapshot_folder']);
        $runIds = $runs->map(static fn (PluginCheckRun $run): string => $run->id);
        $snapshots = $runs->pluck('snapshot_folder')->filter()->values()->all();

        $plugin->remove($actor);

        yield new DeletePluginFiles($digests->values()->all(), $runIds->values()->all(), $snapshots);

        foreach ($projects as $projectId) {
            yield new DeleteCheckMemory($projectId);
        }

        return null;
    }
}
