<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Projects\Commands\DeleteProjectStorage\DeleteProjectStorageCommand;
use Domain\Projects\Data\DeleteProjectStorageData;
use Domain\Projects\Data\StorageContentsData;
use Domain\Projects\Dto\ContentsRecord;
use Domain\Projects\Dto\WorktreeState;
use Domain\Projects\Models\Project;
use Domain\Projects\Resources\ProjectCheckoutResource;
use Domain\Projects\Resources\ProjectStorageResource;
use Domain\Projects\Support\RecordedContents;
use Domain\Projects\Support\StorageContentsReader;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Deletes a worktree nobody works in any more, unless it holds something new: a file no commit has or a commit that is
 * merged nowhere. By force it goes with its files; its commits then stay on its branch in the repository of the project.
 */
final class RemoveAbandonedWorktree implements BusMessage, ShouldBeUnique, ShouldQueue
{
    public int $tries = 1;

    /**
     * Reading a large copy can take minutes: it runs on the worker for long jobs.
     */
    public string $connection = 'long';

    /**
     * How long, in seconds, the job of a killed worker holds back the next one.
     */
    public int $uniqueFor = 900;

    /**
     * @param  string  $projectId
     * @param  string  $storageId
     * @param  list<string>  $lostFiles  the loose files that may be lost
     * @param  bool  $isForced
     */
    private function __construct(
        public readonly string $projectId,
        public readonly string $storageId,
        public readonly array $lostFiles,
        public readonly bool $isForced,
    ) {}

    /**
     * The removal of a worktree that holds nothing but these loose files.
     *
     * @param  ProjectCheckoutResource  $checkout
     * @param  list<string>  $lostFiles
     * @return self
     */
    public static function of(ProjectCheckoutResource $checkout, array $lostFiles = []): self
    {
        return new self($checkout->projectId, $checkout->storageId, $lostFiles, isForced: false);
    }

    /**
     * The removal of a worktree with all it holds.
     */
    public static function byForce(ProjectCheckoutResource $checkout): self
    {
        return new self($checkout->projectId, $checkout->storageId, lostFiles: [], isForced: true);
    }

    /**
     * One run for the same worktree at a time.
     */
    public function uniqueId(): string
    {
        return $this->storageId;
    }

    /**
     * Starts the deletion with exactly the contents that were read, so a file made since then keeps the worktree.
     */
    public function handle(StorageContentsReader $reader, RecordedContents $recorded, CommandBus $commands): void
    {
        $project = Project::query()->findOrFail($this->projectId);
        $storage = $project->getStorage($this->storageId);

        if (! $storage->isDeletable()) {
            return;
        }

        foreach ($this->agreedContentsOf($storage->asResource(), $reader) as $contents) {
            $recorded->record($storage, ContentsRecord::of($contents));

            $data = DeleteProjectStorageData::new($contents->fingerprint);

            $commands->dispatch(new DeleteProjectStorageCommand($this->projectId, $this->storageId, $data));
        }
    }

    /**
     * What goes with the worktree; none while it holds something new and does not go by force.
     *
     * @param  ProjectStorageResource  $worktree
     * @param  StorageContentsReader  $reader
     * @return Option<StorageContentsData>
     */
    private function agreedContentsOf(ProjectStorageResource $worktree, StorageContentsReader $reader): Option
    {
        if ($this->isForced) {
            return new Some($reader->contentsOf($worktree));
        }

        $remains = $reader->worktreeRemainsOf($worktree);

        return Option::when(! $this->holdsSomethingNew($remains->state), $remains->contents);
    }

    /**
     * Whether the worktree holds more than the files that may be lost.
     */
    private function holdsSomethingNew(WorktreeState $state): bool
    {
        return $state->commits !== [] || array_diff($state->files, $this->lostFiles) !== [];
    }
}
