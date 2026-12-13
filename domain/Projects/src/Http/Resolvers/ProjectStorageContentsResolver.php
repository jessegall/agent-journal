<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Resolvers;

use App\Http\Data\PageActionData;
use App\Http\Data\ReaderLineData;
use App\Http\Data\ReaderSectionData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Projects\Commands\DeleteProjectStorage\DeleteProjectStorageCommand;
use Domain\Projects\Data\ProjectStorageContentsData;
use Domain\Projects\Data\StorageContentsData;
use Domain\Projects\Data\StorageDeletionData;
use Domain\Projects\Data\StorageEntryData;
use Domain\Projects\Enums\StorageEntryType;
use Domain\Projects\Http\Requests\ProjectRequest;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Support\CheckoutGitRunner;
use Domain\Projects\Support\FolderSourceResolver;
use Illuminate\Support\Number;
use Override;

/**
 * What would be lost with each copy or volume of the project the address names, read with Git in each.
 *
 * @implements PageResolver<ProjectStorageContentsData>
 */
final readonly class ProjectStorageContentsResolver implements PageResolver
{
    public function __construct(
        private ProjectRequest $request,
        private CheckoutGitRunner $git,
        private FolderSourceResolver $folderSources,
    ) {}

    /**
     * The contents of every copy or volume of the project that can be deleted.
     */
    #[Override]
    public function resolve(): ProjectStorageContentsData
    {
        $project = $this->request->record();
        $storages = [];

        foreach ($project->allStorages()->filter->isDeletable() as $storage) {
            $storages[] = $this->deletionOf($project, $storage);
        }

        return ProjectStorageContentsData::from(['storages' => $storages]);
    }

    /**
     * What would be lost with the storage, and the Delete that agrees to exactly that.
     */
    private function deletionOf(Project $project, ProjectStorage $storage): StorageDeletionData
    {
        $contents = $this->git->contentsOf($this->folderSources->sourceOf($storage));
        $hasTestedBackup = $project->hasTestedBackupsOf($storage->id);
        $tested = __('projects.storage_delete_dialog.tested_backup');
        $untested = __('projects.storage_delete_dialog.no_tested_backup');
        $backupLine = ReaderLineData::from(['text' => $hasTestedBackup ? $tested : $untested]);

        $backupSection = ReaderSectionData::from([
            'title' => __('projects.storage_delete_dialog.backup'),
            'lines' => [
                $backupLine,
            ],
        ]);

        return StorageDeletionData::from([
            'storageId' => $storage->id,
            'sections' => [
                ...self::sectionsOf($contents),
                $backupSection,
            ],
            'deleteAction' => self::deleteActionOf($project, $storage, $contents),
        ]);
    }

    /**
     * One section per type of entry, in the order of the types; one line saying nothing would be lost when it is empty.
     *
     * @return list<ReaderSectionData>
     */
    private static function sectionsOf(StorageContentsData $contents): array
    {
        $sections = [];

        foreach (StorageEntryType::cases() as $type) {
            $lines = [];

            foreach ($contents->entries as $entry) {
                $isOfType = $entry->type === $type;

                if ($isOfType) {
                    $lines[] = self::lineOf($entry);
                }
            }

            if ($lines !== []) {
                $sections[] = ReaderSectionData::from(['title' => self::titleOf($type), 'lines' => $lines]);
            }
        }

        if ($sections === []) {
            $nothing = ReaderLineData::from(['text' => __('projects.storage_delete_dialog.nothing_lost')]);

            $sections[] = ReaderSectionData::from([
                'title' => __('projects.storage_delete_dialog.files'),
                'lines' => [
                    $nothing,
                ],
            ]);
        }

        return $sections;
    }

    /**
     * The entry's name with its size or its number of commits.
     */
    private static function lineOf(StorageEntryData $entry): ReaderLineData
    {
        $note = match ($entry->type) {
            StorageEntryType::New, StorageEntryType::Ignored => Number::fileSize($entry->amount),
            StorageEntryType::SideBranch => trans_choice('projects.storage_delete_dialog.commits', $entry->amount),
            default => '',
        };

        return ReaderLineData::from(['text' => $entry->name, 'note' => $note]);
    }

    /**
     * What the dialog calls the entries of the type.
     */
    private static function titleOf(StorageEntryType $type): string
    {
        return match ($type) {
            StorageEntryType::Staged => __('projects.storage_delete_dialog.staged'),
            StorageEntryType::Changed => __('projects.storage_delete_dialog.changed'),
            StorageEntryType::New => __('projects.storage_delete_dialog.new'),
            StorageEntryType::Ignored => __('projects.storage_delete_dialog.ignored'),
            StorageEntryType::SideBranch => __('projects.storage_delete_dialog.side'),
            StorageEntryType::Stash => __('projects.storage_delete_dialog.stash'),
            StorageEntryType::ReflogCommit => __('projects.storage_delete_dialog.reflog'),
        };
    }

    /**
     * Delete, which agrees to lose exactly the contents shown.
     */
    private static function deleteActionOf(
        Project $project,
        ProjectStorage $storage,
        StorageContentsData $contents,
    ): PageActionData {
        $label = __('projects.storage_delete_dialog.delete');

        return PageActionData::ofCommand($label, DeleteProjectStorageCommand::class, $project->id, [
            'storage' => $storage->id,
            'agreedDigest' => $contents->digest(),
            'notice' => __('projects.storage_delete_dialog.deleting'),
        ]);
    }
}
