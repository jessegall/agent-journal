<?php

declare(strict_types=1);

namespace Domain\Plugins\Jobs;

use App\Engine\Actors\CurrentActor;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Docker\Dto\MountSource;
use App\Engine\Options\Some;
use Domain\Plugins\Dto\PendingCopy;
use Domain\Plugins\Events\CopiedToolRan;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Support\CheckoutSnapshotter;
use Domain\Plugins\Support\CopyRequests;
use Domain\Plugins\Support\LinkedFolderSnapshotter;
use Domain\Plugins\Support\PluginToolContainer;
use Domain\Plugins\Support\PluginToolRunner;
use Domain\Plugins\Support\ReceivedFileDisk;
use Domain\Plugins\Support\SnapshotVolume;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Runs a tool on the files a machine sent of an agent's copy, and hands the agent what it printed.
 */
final class RunCopiedTool implements BusMessage, ShouldQueue
{
    public int $timeout = 900;

    public function __construct(public readonly string $processId) {}

    /**
     * Unpacks the files, runs the tool on them and removes them; nothing for a call that no longer waits.
     */
    public function handle(
        CopyRequests $requests,
        LinkedFolderSnapshotter $snapshots,
        PluginToolRunner $runner,
        CurrentActor $current,
        Dispatcher $events,
        ReceivedFileDisk $received,
        SnapshotVolume $volume,
    ): void {
        foreach ($requests->take($this->processId) as $call) {
            $snapshot = $snapshots->snapshotFor($this->processId, new Some($call->baseFolder));
            $text = self::unreadablePrompt();
            $choice = self::choiceOf($call);

            if ($snapshot->isCaptured()) {
                $copy = MountSource::of(CheckoutSnapshotter::VOLUME)
                    ->folder($snapshot->folder)
                    ->readOnlyAt(PluginToolContainer::COPY_FOLDER);

                $text = $current->actingAs(
                    $call->actorId,
                    static fn (): string => $runner->textFor($choice, $call, [$copy]),
                );
            }

            $events->dispatch(new CopiedToolRan($this->processId, $call->actorId, $text));

            $volume->remove([$snapshot->folder]);

            $received->forget($this->processId);
        }
    }

    /**
     * The plugin of the call as it is on for the project.
     */
    private static function choiceOf(PendingCopy $call): ProjectPlugin
    {
        return Plugin::query()->findOrFail($call->pluginId)->getProjectPlugin($call->projectPluginId);
    }

    /**
     * What the agent reads when the copy could not be read.
     */
    private static function unreadablePrompt(): string
    {
        return __('plugins.prompts.copy.unreadable');
    }
}
