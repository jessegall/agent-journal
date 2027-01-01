<?php

declare(strict_types=1);

namespace Domain\Plugins\Jobs;

use App\Engine\Actors\CurrentActor;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Docker\Dto\MountSource;
use App\Engine\Queue\Enums\WorkerLine;
use Domain\Plugins\Dto\PendingCopy;
use Domain\Plugins\Enums\MissingToolAnswer;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Support\CheckoutSnapshotter;
use Domain\Plugins\Support\CopyCallEnder;
use Domain\Plugins\Support\CopyRequests;
use Domain\Plugins\Support\LinkedFolderSnapshotter;
use Domain\Plugins\Support\PluginToolContainer;
use Domain\Plugins\Support\PluginToolRunner;
use Domain\Plugins\Support\ReceivedFileDisk;
use Domain\Plugins\Support\SnapshotVolume;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;
use Illuminate\Queue\Attributes\Tries;

/**
 * Runs a tool on the files a machine sent of an agent's copy, and hands the agent what it printed.
 */
#[Tries(3), Backoff(5)]
#[Queue(WorkerLine::AWAITED_QUEUE), Connection('copies')]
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
        CopyCallEnder $calls,
        ReceivedFileDisk $received,
        SnapshotVolume $volume,
    ): void {
        foreach ($requests->find($this->processId) as $call) {
            $snapshot = $snapshots->snapshotFor($this->processId, $call->baseFolder);
            $choice = self::choiceOf($call);

            if ($snapshot->isCaptured()) {
                $copy = MountSource::of(CheckoutSnapshotter::VOLUME)
                    ->folder($snapshot->folder)
                    ->readOnlyAt(PluginToolContainer::COPY_FOLDER);

                $text = $current->actingAs(
                    $call->actorId,
                    static fn (): string => $runner->textFor($choice, $call, [$copy]),
                );

                $calls->endWith($this->processId, $text);
            } else {
                $calls->endWithout($this->processId, MissingToolAnswer::Unreadable);
            }

            $volume->remove([$snapshot->folder]);

            $received->forget($this->processId);
        }
    }

    /**
     * Ends the call of a job that failed for good.
     */
    public function failed(): void
    {
        app(CopyCallEnder::class)->endWithout($this->processId, MissingToolAnswer::ToolFailed);

        app(ReceivedFileDisk::class)->forget($this->processId);
    }

    /**
     * The plugin of the call as it is on for the project.
     */
    private static function choiceOf(PendingCopy $call): ProjectPlugin
    {
        $plugin = Plugin::query()->findOrFail($call->pluginId);

        return $plugin->getProjectPlugin($call->projectPluginId);
    }
}
