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
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Deletes the own folder of a deleted agent when it holds nothing. One with files in it stays for a user to look at.
 */
#[RunEvery(30)]
final class EmptyAgentFolderCleanup implements BusMessage, ShouldQueue
{
    /**
     * Where a folder is remembered once it was looked in: nobody works in it any more, so once a day is enough.
     */
    private const string LOOKED_IN = 'projects.looked-in-agent-folder:';

    /**
     * Reading what a folder holds takes longer than the worker of the short jobs allows.
     */
    public string $connection = 'long';

    /**
     * Looks in each folder that was first seen without its agent before the waiting days.
     */
    public function handle(
        ScratchFolderReader $folders,
        CommandBus $commands,
        Settings $settings,
        Repository $cache,
    ): void {
        $seenBefore = now()->subDays($settings->numberOf(RemakeableVolumeCleanup::WAITING_DAYS));

        $volumes = UnusedVolume::query()
            ->withFaults([VolumeFault::AgentDeleted])
            ->seenBefore($seenBefore)
            ->with('scratchVolume');

        foreach ($volumes->inPartsById() as $volume) {
            $isNewLook = $cache->add(self::LOOKED_IN.$volume->id, true, now()->addDay());

            foreach (Option::fromValue($volume->scratchVolume) as $scratch) {
                if ($isNewLook) {
                    $this->deleteEmpty($scratch, $folders, $commands);
                }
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
