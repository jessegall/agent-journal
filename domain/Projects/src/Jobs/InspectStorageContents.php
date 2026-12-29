<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use Carbon\CarbonImmutable;
use Domain\Projects\Dto\ContentsRecord;
use Domain\Projects\Events\ProjectStorageContentsRead;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Support\CheckoutGitRunner;
use Domain\Projects\Support\FolderSourceResolver;
use Domain\Projects\Support\RecordedContents;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Http\Client\ConnectionException;

/**
 * Reads with Git what one storage holds that would be lost, outside every request, and records it.
 */
final class InspectStorageContents implements BusMessage, ShouldBeUnique, ShouldQueue
{
    public int $tries = 1;

    public string $connection = 'long';

    /**
     * How long, in seconds, the job of a killed worker holds back the next one.
     */
    public int $uniqueFor = 600;

    public function __construct(public readonly string $projectId, public readonly string $storageId) {}

    /**
     * One inspection of the same storage at a time.
     */
    public function uniqueId(): string
    {
        return $this->storageId;
    }

    /**
     * Records what the storage holds, or that it could not be read, and announces it; a storage that is gone is left alone.
     */
    public function handle(
        CheckoutGitRunner $git,
        FolderSourceResolver $folders,
        RecordedContents $recorded,
        Dispatcher $events,
    ): void {
        foreach (Project::findById($this->projectId) as $project) {
            foreach ($project->allStorages()->where('id', $this->storageId) as $storage) {
                $recorded->record($storage, self::foundIn($storage, $git, $folders));

                $events->dispatch(new ProjectStorageContentsRead($project->id, $project->number));
            }
        }
    }

    /**
     * What Git finds in the storage now.
     */
    private static function foundIn(
        ProjectStorage $storage,
        CheckoutGitRunner $git,
        FolderSourceResolver $folders,
    ): ContentsRecord {
        $at = CarbonImmutable::now()->getTimestamp();

        try {
            $folder = $folders->gitFolderOf($storage->asResource());

            return new ContentsRecord(new Some($git->contentsOf($folder)), $git->changedFiles($folder), $at);
        } catch (ProjectRefused|ConnectionException) {
            return new ContentsRecord(new None(), [], $at);
        }
    }
}
