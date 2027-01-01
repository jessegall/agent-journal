<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\Options\Option;
use App\Engine\Projects\Commands\DeleteScratchVolume\DeleteScratchVolumeCommand;
use App\Engine\Projects\Data\DeleteScratchVolumeData;
use App\Engine\Projects\Models\ScratchVolume;
use App\Engine\Projects\ScratchFolderReader;
use App\Engine\Settings\Contracts\Settings;
use Domain\Projects\Enums\VolumeFault;
use Domain\Projects\Models\UnusedVolume;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Deletes the own folder of a deleted agent when it holds nothing. One with files in it stays for a user to look at.
 */
#[RunEvery(30)]
final class EmptyAgentFolderCleanup implements BusMessage, ShouldQueue
{
    /**
     * How many folders one round looks in, as each look reads a volume in a container.
     */
    private const int LIMIT = 20;

    /**
     * Reading what a folder holds takes longer than the worker of the short jobs allows.
     */
    public string $connection = 'long';

    /**
     * Looks in the folders that are due, first seen without their agent before the waiting days. Nobody works in such a
     * folder any more, so once a day is enough.
     */
    public function handle(ScratchFolderReader $folders, CommandBus $commands, Settings $settings): void
    {
        $seenBefore = now()->subDays($settings->numberOf(RemakeableVolumeCleanup::WAITING_DAYS));

        $volumes = UnusedVolume::query()
            ->withFaults([VolumeFault::AgentDeleted])
            ->seenBefore($seenBefore)
            ->dueForLook()
            ->with('scratchVolume')
            ->limit(self::LIMIT)
            ->get();

        if ($volumes->isEmpty()) {
            return;
        }

        $volumeIds = $volumes->map(static fn (UnusedVolume $volume): string => $volume->id)->values()->all();

        UnusedVolume::lookAgainAt($volumeIds, now()->addDay());

        foreach ($volumes as $volume) {
            foreach (Option::fromValue($volume->scratchVolume) as $scratch) {
                $this->deleteEmpty($scratch, $folders, $commands);
            }
        }
    }

    /**
     * Deletes the folder when it holds nothing and no container uses it. The delete looks in it once more itself.
     */
    private function deleteEmpty(ScratchVolume $scratch, ScratchFolderReader $folders, CommandBus $commands): void
    {
        foreach ($folders->folderOf($scratch->asResource()) as $folder) {
            if ($folder->isInUse || ! $folder->snapshot->isEmpty()) {
                continue;
            }

            $data = DeleteScratchVolumeData::new($folder->snapshot->digest);

            $commands->dispatch(new DeleteScratchVolumeCommand($scratch->id, $data));
        }
    }
}
