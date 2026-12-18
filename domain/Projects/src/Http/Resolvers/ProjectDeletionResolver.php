<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Resolvers;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\DeletionData;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderLineData;
use App\Http\Data\ReaderSectionData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Requests\DialogRecordRequest;
use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Domain\Projects\Commands\DeleteProjectStorage\DeleteProjectStorageCommand;
use Domain\Projects\Data\DockerStoreFolderData;
use Domain\Projects\Data\StorageContentsData;
use Domain\Projects\Data\StorageEntryData;
use Domain\Projects\Enums\StorageEntryType;
use Domain\Projects\Http\Requests\ProjectRequest;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Support\StorageContentsReader;
use Illuminate\Support\Number;
use Override;

/**
 * What would be lost with the project the address names, or with the one copy the dialog shows, read with Git in each
 * volume it needs.
 *
 * @implements PageResolver<DeletionData>
 */
final readonly class ProjectDeletionResolver implements PageResolver
{
    public function __construct(
        private ProjectRequest $request,
        private DialogRecordRequest $dialog,
        private StorageContentsReader $storageContents,
        private ActorNameReader $actorNames,
    ) {}

    /**
     * The project's own deletion when the dialog shows the project, else the deletion of the copy it shows.
     */
    #[Override]
    public function resolve(): DeletionData
    {
        $project = $this->request->record();
        $recordId = $this->dialog->recordId();
        $isProjectShown = $recordId === $project->id;

        if ($isProjectShown) {
            return $this->projectDeletionOf($project, $this->storageContents->volumeContentsOf($project));
        }

        $storage = $project->deletableStorage($project->getStorage($recordId));
        $contents = $this->storageContents->contentsOf($storage);

        return self::storageDeletionOf($project, $storage, $contents);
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

        return DeletionData::of($storage->id, __('projects.storage_delete_dialog.title'), __('projects.storage_delete_dialog.line'), [
            ...self::sectionsOf($contents),
            ...self::dockerSectionsOf($project->dockerFoldersOf($storage)),
            $backupSection,
        ], PageActionData::ofCommand($label, DeleteProjectStorageCommand::class, $project->id, $values));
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

        return DeletionData::of($project->id, __('projects.actions.delete_question'), __('projects.project_delete_dialog.line'), [
            $agentSection,
            ...self::volumeSectionsOf($project, $contents),
            ...self::dockerSectionsOf($project->dockerFolders()),
            $backupSection,
        ], PageActionData::ofCommand($label, DeleteProjectCommand::class, $project->id, $values));
    }

    /**
     * The section that says the folders' Docker images, containers and databases go too, when any folder kept them.
     *
     * @param  list<DockerStoreFolderData>  $folders
     * @return list<ReaderSectionData>
     */
    private static function dockerSectionsOf(array $folders): array
    {
        if ($folders === []) {
            return [];
        }

        $line = ReaderLineData::from(['text' => __('projects.docker.deleted_too')]);

        return [
            ReaderSectionData::from([
                'title' => __('projects.docker.title'),
                'lines' => [
                    $line,
                ],
            ]),
        ];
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
        foreach (self::amountOf($entry) as $amount) {
            return ReaderLineData::withNote($entry->name, $amount);
        }

        return ReaderLineData::from(['text' => $entry->name]);
    }

    /**
     * The entry's name with what it is and its size or number of commits.
     */
    private static function labelledLineOf(StorageEntryData $entry): ReaderLineData
    {
        $pieces = [self::titleOf($entry->type)];

        foreach (self::amountOf($entry) as $amount) {
            $pieces[] = $amount;
        }

        return ReaderLineData::withNote($entry->name, implode(' ', $pieces));
    }

    /**
     * The size of a file or the number of commits of a branch; none for the other entries.
     *
     * @param  StorageEntryData  $entry
     * @return Option<string>
     */
    private static function amountOf(StorageEntryData $entry): Option
    {
        return match ($entry->type) {
            StorageEntryType::New, StorageEntryType::Ignored => new Some(Number::fileSize($entry->amount)),
            StorageEntryType::BranchCommits, StorageEntryType::SideBranch => new Some(self::commitsOf($entry)),
            default => new None(),
        };
    }

    /**
     * The number of commits of a branch, in words.
     */
    private static function commitsOf(StorageEntryData $entry): string
    {
        return trans_choice('projects.storage_delete_dialog.commits', $entry->amount);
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
