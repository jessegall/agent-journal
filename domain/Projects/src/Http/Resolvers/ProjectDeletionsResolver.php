<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Resolvers;

use App\Engine\Actors\ActorNameReader;
use App\Http\Data\DeletionData;
use App\Http\Data\DeletionsData;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderLineData;
use App\Http\Data\ReaderSectionData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Domain\Projects\Commands\DeleteProjectStorage\DeleteProjectStorageCommand;
use Domain\Projects\Data\StorageContentsData;
use Domain\Projects\Data\StorageEntryData;
use Domain\Projects\Enums\StorageEntryType;
use Domain\Projects\Http\Requests\ProjectRequest;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Support\CheckoutGitRunner;
use Domain\Projects\Support\FolderSourceResolver;
use Illuminate\Support\Number;
use Override;

/**
 * What would be lost with the project the address names and with each of its copies, read with Git in each volume.
 *
 * @implements PageResolver<DeletionsData>
 */
final readonly class ProjectDeletionsResolver implements PageResolver
{
    public function __construct(
        private ProjectRequest $request,
        private CheckoutGitRunner $git,
        private FolderSourceResolver $folderSources,
        private ActorNameReader $actorNames,
    ) {}

    /**
     * The deletion of every copy that can be deleted, then the project's own.
     */
    #[Override]
    public function resolve(): DeletionsData
    {
        $project = $this->request->record();
        $contents = $this->contentsOf($project);

        $deletions = [
            ...self::storageDeletionsOf($project, $contents),
            $this->projectDeletionOf($project, $contents),
        ];

        return DeletionsData::from(['deletions' => $deletions]);
    }

    /**
     * What only each volume of the project holds, by the id of its storage.
     *
     * @param  Project  $project
     * @return array<string, StorageContentsData>
     */
    private function contentsOf(Project $project): array
    {
        $contents = [];

        foreach ($project->allVolumeStorages() as $storage) {
            $contents[$storage->id] = $this->git->contentsOf($this->folderSources->sourceOf($storage));
        }

        return $contents;
    }

    /**
     * The deletion of every copy of the project that can be deleted.
     *
     * @param  Project  $project
     * @param  array<string, StorageContentsData>  $contents
     * @return list<DeletionData>
     */
    private static function storageDeletionsOf(Project $project, array $contents): array
    {
        $deletions = [];

        foreach ($project->allStorages()->filter->isDeletable() as $storage) {
            $deletions[] = self::storageDeletionOf($project, $storage, $contents[$storage->id]);
        }

        return $deletions;
    }

    /**
     * What would be lost with the copy, and the Delete that agrees to exactly that.
     */
    private static function storageDeletionOf(
        Project $project,
        ProjectStorage $storage,
        StorageContentsData $contents,
    ): DeletionData {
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

        $values = [
            'storage' => $storage->id,
            'agreedDigest' => $contents->fingerprint,
            'notice' => __('projects.storage_delete_dialog.deleting'),
        ];

        $label = __('projects.storage_delete_dialog.delete');
        $delete = PageActionData::ofCommand($label, DeleteProjectStorageCommand::class, $project->id, $values);

        $title = __('projects.storage_delete_dialog.title');
        $line = __('projects.storage_delete_dialog.line');

        return DeletionData::of($storage->id, $title, $line, [...self::sectionsOf($contents), $backupSection], $delete);
    }

    /**
     * The agents that work in the project, what only each of its volumes holds and its backups, with the Delete that
     * agrees to lose exactly that.
     *
     * @param  Project  $project
     * @param  array<string, StorageContentsData>  $contents
     * @return DeletionData
     */
    private function projectDeletionOf(Project $project, array $contents): DeletionData
    {
        $actorIds = $project->allWorkingCheckouts()->map(self::actorOf(...))->unique()->values()->all();
        $names = $this->actorNames->namesOf($actorIds);
        $agentLines = [];

        foreach ($names as $name) {
            $agentLines[] = ReaderLineData::from(['text' => $name]);
        }

        $noAgent = ReaderLineData::from(['text' => __('projects.project_delete_dialog.no_agent')]);

        $agentSection = ReaderSectionData::from([
            'title' => __('projects.project_delete_dialog.agents'),
            'lines' => $agentLines === [] ? [$noAgent] : $agentLines,
        ]);

        $backupText = trans_choice('projects.project_delete_dialog.backups', $project->countWrittenBackups());

        $backupSection = ReaderSectionData::from([
            'title' => __('projects.storage_delete_dialog.backup'),
            'lines' => [
                [
                    'text' => $backupText,
                ],
            ],
        ]);

        $values = [
            'agreedDigest' => StorageContentsData::combined(array_values($contents))->fingerprint,
            'notice' => __('projects.actions.deleted'),
        ];

        $label = __('core.page_action.delete');
        $delete = PageActionData::ofCommand($label, DeleteProjectCommand::class, $project->id, $values);

        $title = __('projects.actions.delete_question');
        $line = __('projects.project_delete_dialog.line');

        return DeletionData::of($project->id, $title, $line, [
            $agentSection,
            ...self::volumeSectionsOf($project, $contents),
            $backupSection,
        ], $delete);
    }

    /**
     * One section per volume of the project that holds something only it has, titled with what it is.
     *
     * @param  Project  $project
     * @param  array<string, StorageContentsData>  $contents
     * @return list<ReaderSectionData>
     */
    private static function volumeSectionsOf(Project $project, array $contents): array
    {
        $sections = [];

        foreach ($contents as $storageId => $volume) {
            $lines = array_map(self::labelledLineOf(...), $volume->entries);

            if ($lines !== []) {
                $label = $project->getStorage($storageId)->label();
                $title = __('projects.project_delete_dialog.volume', ['files' => $label]);

                $sections[] = ReaderSectionData::from(['title' => $title, 'lines' => $lines]);
            }
        }

        return $sections;
    }

    /**
     * One section per type of entry, in the order of the types; one line saying nothing would be lost when it is empty.
     *
     * @param  StorageContentsData  $contents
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
        return ReaderLineData::from(['text' => $entry->name, 'note' => self::amountOf($entry)]);
    }

    /**
     * The entry's name with what it is and its size or number of commits.
     */
    private static function labelledLineOf(StorageEntryData $entry): ReaderLineData
    {
        $note = trim(self::titleOf($entry->type).' '.self::amountOf($entry));

        return ReaderLineData::from(['text' => $entry->name, 'note' => $note]);
    }

    /**
     * The size of a file or the number of commits of a branch; nothing for the other entries.
     */
    private static function amountOf(StorageEntryData $entry): string
    {
        return match ($entry->type) {
            StorageEntryType::New, StorageEntryType::Ignored => Number::fileSize($entry->amount),
            StorageEntryType::BranchCommits, StorageEntryType::SideBranch => trans_choice('projects.storage_delete_dialog.commits', $entry->amount),
            default => '',
        };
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
            StorageEntryType::BranchCommits => __('projects.storage_delete_dialog.branch_commits'),
            StorageEntryType::SideBranch => __('projects.storage_delete_dialog.side'),
            StorageEntryType::Stash => __('projects.storage_delete_dialog.stash'),
            StorageEntryType::ReflogCommit => __('projects.storage_delete_dialog.reflog'),
        };
    }

    /**
     * The actor whose checkout it is.
     */
    private static function actorOf(ProjectCheckout $checkout): string
    {
        return $checkout->actor_id;
    }
}
