<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationOptionData;
use App\Http\Data\DeletionData;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderLineData;
use App\Http\Data\ReaderSectionData;
use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Domain\Projects\Commands\DeleteProjectStorage\DeleteProjectStorageCommand;
use Domain\Projects\Contracts\ProjectRecords;
use Domain\Projects\Data\DockerStoreFolderData;
use Domain\Projects\Data\ProjectDeletionData;
use Domain\Projects\Data\StorageContentsData;
use Domain\Projects\Data\StorageEntryData;
use Domain\Projects\Dto\ContentsRecord;
use Domain\Projects\Enums\StorageEntryType;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Support\RecordedContents;
use Illuminate\Support\Number;

/**
 * What would be lost with a project, or with one of its copies, as the last inspection of each volume recorded it.
 */
final readonly class ProjectDeletionReader
{
    public function __construct(
        private RecordedContents $recorded,
        private WorkingAgentReader $agents,
        private Journal $journal,
    ) {}

    /**
     * The deletion as a dialog shows it: itself, or why it cannot be shown yet.
     *
     * @param  string  $title
     * @param  iterable<ProjectStorage>  $storages
     * @param  Option<DeletionData>  $deletion
     * @return ProjectDeletionData
     */
    public function shownOf(string $title, iterable $storages, Option $deletion = new None()): ProjectDeletionData
    {
        $notice = __('projects.storage_delete_dialog.checking');

        foreach ($storages as $storage) {
            foreach ($this->recorded->find($storage) as $record) {
                if ($record->contents->isEmpty()) {
                    $notice = __('projects.refused.changes_unread');
                }
            }
        }

        return ProjectDeletionData::from([
            'deletion' => $deletion,
            'title' => $title,
            'notice' => $notice,
        ]);
    }

    /**
     * What would be lost with the copy, and the Delete that agrees to exactly that; none until the copy was read.
     *
     * @param  Project  $project
     * @param  ProjectStorage  $storage
     * @return Option<DeletionData>
     */
    public function storageDeletionOf(Project $project, ProjectStorage $storage): Option
    {
        return $this->readContentsOf([$storage])->map(
            fn (array $contents): DeletionData => self::storageDeletion($project, $storage, $contents[$storage->id]),
        );
    }

    /**
     * What was recorded of each storage, asking for each inspection that is due; none until all were read.
     *
     * @param  iterable<ProjectStorage>  $storages
     * @return Option<array<string, StorageContentsData>>
     */
    private function readContentsOf(iterable $storages): Option
    {
        $contents = [];
        $isComplete = true;

        foreach ($storages as $storage) {
            $this->recorded->inspectWhenDue($storage);

            $found = $this->recorded->find($storage)->flatMap(
                static fn (ContentsRecord $record): Option => $record->contents,
            );

            foreach ($found as $read) {
                $contents[$storage->id] = $read;
            }

            $isComplete = $isComplete && $found->isDefined();
        }

        return Option::when($isComplete, static fn (): array => $contents);
    }

    /**
     * The deletion of the copy with what was read of it.
     */
    private static function storageDeletion(
        Project $project,
        ProjectStorage $storage,
        StorageContentsData $contents,
    ): DeletionData {

        $delete = PageActionData::ofCommand(
            __('core.frontend.words.delete'),
            DeleteProjectStorageCommand::class,
            $project->id,
            [
                'storage' => $storage->id,
                'agreedDigest' => $contents->fingerprint,
                'notice' => __('projects.storage_delete_dialog.deleting'),
            ],
        );

        $backupTitle = __('projects.storage_delete_dialog.backup');

        $sections = [
            ...self::sectionsOf($contents),
            ...self::dockerSectionsOf($project->dockerFoldersOf($storage)),
            ReaderSectionData::ofTexts($backupTitle, [self::backupTextOf($storage)]),
        ];

        $title = __('projects.storage_delete_dialog.title');

        return DeletionData::of($storage->id, $title, __('projects.storage_delete_dialog.line'), $sections, $delete);
    }

    /**
     * The agents that work in the project, or that none does.
     */
    private function agentSectionOf(Project $project): ReaderSectionData
    {
        $names = array_values(array_column($this->agents->agentsOf($project), 'name', 'actorId'));
        $texts = Option::fromValue($names)->getOrElse([__('projects.project_delete_dialog.no_agent')]);

        return ReaderSectionData::ofTexts(__('projects.project_delete_dialog.agents'), $texts);
    }

    /**
     * Whether a tested backup holds the files of the storage.
     */
    private static function backupTextOf(ProjectStorage $storage): string
    {
        if ($storage->hasTestedBackups()) {
            return __('projects.storage_delete_dialog.tested_backup');
        }

        return __('projects.storage_delete_dialog.no_tested_backup');
    }

    /**
     * The agents that work in the project, what only each of its volumes holds and its backups, with the Delete that
     * agrees to lose exactly that; none until every volume was read.
     *
     * @param  Project  $project
     * @return Option<DeletionData>
     */
    public function deletionOf(Project $project): Option
    {
        return $this->readContentsOf($project->allVolumeStorages())
            ->map(fn (array $contents): DeletionData => $this->projectDeletion($project, $contents));
    }

    /**
     * The deletion of the project with what was read of its volumes.
     *
     * @param  Project  $project
     * @param  array<string, StorageContentsData>  $contents
     * @return DeletionData
     */
    private function projectDeletion(Project $project, array $contents): DeletionData
    {

        $delete = PageActionData::ofCommand(__('core.frontend.words.delete'), DeleteProjectCommand::class, $project->id, [
            'agreedDigest' => StorageContentsData::combined(array_values($contents))->fingerprint,
            'notice' => __('projects.actions.deleted'),
        ]);

        $backupTitle = __('projects.storage_delete_dialog.backup');
        $backups = trans_choice('projects.project_delete_dialog.backups', $project->countWrittenBackups());

        $sections = [
            $this->agentSectionOf($project),
            ...self::volumeSectionsOf($project, $contents),
            ...self::dockerSectionsOf($project->dockerFolders()),
            ReaderSectionData::ofTexts($backupTitle, [$backups]),
        ];

        $title = __('projects.actions.delete_question');

        return DeletionData::of($project->id, $title, __('projects.project_delete_dialog.line'), $sections, $delete)
            ->withChoiceWhenSet($this->destinationFieldOf($project));
    }

    /**
     * The one choice where all records go that stay, such as the unfinished tasks and the notes; none when the project
     * has none.
     *
     * @param  Project  $project
     * @return Option<CreationFieldData>
     */
    private function destinationFieldOf(Project $project): Option
    {
        $none = CreationOptionData::from([
            'value' => ProjectRecords::NO_PROJECT,
            'label' => __('projects.project_delete_dialog.no_project'),
        ]);

        $questions = [];

        foreach ($this->journal->extensions()->implementing(ProjectRecords::class)->make() as $records) {
            $questions = [...$questions, ...$records->questionFor($project->id)];
        }

        if ($questions === []) {
            return new None();
        }

        $others = Project::query()->listable()
            ->whereKeyNot($project->id)
            ->orderBy('name')
            ->get()
            ->map(self::optionOf(...));

        $question = implode(' · ', $questions);
        $options = [$none, ...$others->values()->all()];

        return new Some(CreationFieldData::choice('destination', $question, $options, new Some($none->value)));
    }

    /**
     * A project as a place for the records.
     */
    private static function optionOf(Project $project): CreationOptionData
    {
        return CreationOptionData::from([
            'value' => $project->id,
            'label' => $project->name,
        ]);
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
                'lines' => [$line],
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

                $sections[] = ReaderSectionData::from([
                    'title' => $title,
                    'lines' => $lines,
                ]);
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
                $sections[] = ReaderSectionData::from([
                    'title' => self::titleOf($type),
                    'lines' => $lines,
                ]);
            }
        }

        if ($sections === []) {
            $nothing = ReaderLineData::from(['text' => __('projects.storage_delete_dialog.nothing_lost')]);

            $sections[] = ReaderSectionData::from([
                'title' => __('projects.storage_delete_dialog.files'),
                'lines' => [$nothing],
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
}
