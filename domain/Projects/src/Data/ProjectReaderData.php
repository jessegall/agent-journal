<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Http\Data\ReaderLineData;
use App\Http\Data\RecordReaderData;
use Domain\Projects\Dtos\ProjectConnection;
use Domain\Projects\Enums\ProjectLinkStatus;
use Domain\Projects\Http\StorageDeleteDialog;
use Domain\Projects\Jobs\BackUpProjectStorage;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectBackup;
use Domain\Projects\Models\ProjectLink;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Models\StorageOperation;
use Illuminate\Support\Number;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * A project as the reader beside its list shows it, built from the model.
 */
final class ProjectReaderData extends RecordReaderData
{
    private const string ACCESS_LINE = './scripts/folder-access.sh';

    /**
     * The project with its folder, and the line that links a folder of the user's machine while its link waits, or the
     * folder it is linked to.
     */
    public static function fromProject(Project $project): RecordReaderData
    {
        $line = $project->linkCommand();
        $linkedFolder = $project->linkedFolder();

        $reader = self::titled($project->name)
            ->withMeta(__('projects.from_project.with_meta', ['number' => $project->number]))
            ->withFieldWhenSet(__('projects.reader_link_line'), $line)
            ->withFieldWhenSet(__('projects.reader_linked_folder'), $linkedFolder);

        $reader = self::withOpenLineOf($project, $reader);

        $reader = self::withFoldersOf($project, $reader);

        foreach ($project->linkStatus() as $status) {
            $reader = $reader->withState($status->label(), $status->tone());
        }

        return $reader;
    }

    /**
     * The reader with the line that opens the journal in the linked folder, once the project is linked.
     */
    private static function withOpenLineOf(Project $project, RecordReaderData $reader): RecordReaderData
    {
        if (! $project->isLinked()) {
            return $reader;
        }

        return $reader->withCopyableField(__('projects.reader_open_line'), ProjectConnection::OPEN_LINE);
    }

    /**
     * The reader with the project's files, the line to run on the server, where agents work and the link's report.
     */
    private static function withFoldersOf(Project $project, RecordReaderData $reader): RecordReaderData
    {
        $reader = self::withFilesOf($project, $reader);

        $reader = self::withAccessLineOf($project, $reader);

        $reader = self::withAgentWorkOf($project, $reader);

        return self::withReportOf($project, $reader);
    }

    /**
     * The reader with a section of the folders and volumes that hold the project's files, when it has any.
     */
    private static function withFilesOf(Project $project, RecordReaderData $reader): RecordReaderData
    {
        $storages = $project->allStorages();

        if ($storages->isEmpty()) {
            return $reader;
        }

        $link = $project->findLink();
        $usedId = $project->firstReadySource()->map(self::idOf(...))->getOrElse('');

        $lines = [];

        foreach ($storages as $storage) {
            $lines[] = self::lineOf($storage, $link, $usedId);
        }

        $backupLines = [
            ...$project->findLastOperation()->filter(self::hasFailed(...))->map(self::failedWorkLineOf(...)),
            ...$project->findRunningBackup()->map(self::runningBackupLineOf(...)),
            ...$project->findLastBackup()->map(self::lastBackupLineOf(...)),
        ];

        $allLines = array_values([...$lines, ...$backupLines]);

        return $reader->withSection(__('projects.reader.files'), $allLines);
    }

    /**
     * Whether a restore of the backup was tested, or why not.
     */
    private static function restoreTestOf(ProjectBackup $backup): string
    {
        if ($backup->is_restore_tested) {
            return __('projects.reader.backup_tested');
        }

        return $backup->restore_fault->getOrElse(__('projects.reader.backup_not_tested'));
    }

    /**
     * Whether the work failed.
     */
    private static function hasFailed(StorageOperation $operation): bool
    {
        return $operation->hasFailed();
    }

    /**
     * The work on the files that failed, with the reason.
     */
    private static function failedWorkLineOf(StorageOperation $operation): ReaderLineData
    {
        return ReaderLineData::from(['text' => $operation->type->failedLabel(), 'note' => $operation->outcome]);
    }

    /**
     * The backup being made, with how far it came.
     */
    private static function runningBackupLineOf(StorageOperation $operation): ReaderLineData
    {
        return ReaderLineData::from([
            'text' => __('projects.reader.backup_running'),
            'note' => self::backupProgressOf($operation),
        ]);
    }

    /**
     * What the backup waits for, or whether it is being written or tested.
     */
    private static function backupProgressOf(StorageOperation $operation): string
    {
        if ($operation->outcome !== '') {
            return $operation->outcome;
        }

        if ($operation->progress >= BackUpProjectStorage::TESTING_PROGRESS) {
            return __('projects.reader.backup_testing');
        }

        return __('projects.reader.backup_writing');
    }

    /**
     * When the newest backup was made, whether a restore of it was tested and where it lies, with Restore.
     */
    private static function lastBackupLineOf(ProjectBackup $backup): ReaderLineData
    {
        $testedNote = self::restoreTestOf($backup);
        $text = __('projects.reader.last_backup', ['time' => $backup->created_at?->ago()]);
        $note = "{$testedNote} {$backup->disk->label()}";
        $action = ProjectActionsData::restoreActionOf($backup);

        return ReaderLineData::withAction($text, $note, $action);
    }

    /**
     * What the files are and on which machine, whether the project uses them now or what the last inspection found, and
     * Reconnect when they went missing, changed or were refused.
     *
     * @param  ProjectStorage  $storage
     * @param  Option<ProjectLink>  $link
     * @param  string  $usedId  the id of the storage the project uses now
     * @return ReaderLineData
     */
    private static function lineOf(ProjectStorage $storage, Option $link, string $usedId): ReaderLineData
    {
        $facts = [
            self::machineNameOf($storage, $link),
            self::stateOf($storage, $usedId),
            ...self::spaceOf($storage),
        ];

        $note = implode(' · ', $facts);

        $values = [
            'text' => $storage->label(),
            'note' => trim("{$note} {$storage->note}"),
        ];

        if ($storage->status->isReconnectable()) {
            $values['action'] = ProjectActionsData::reconnectActionOf($storage);
        }

        if ($storage->isDeletable()) {
            $values['action'] = StorageDeleteDialog::openActionOf($storage->id);
        }

        return ReaderLineData::from($values);
    }

    /**
     * The machine that holds the storage: the machine of the link for its folder, else this server.
     *
     * @param  ProjectStorage  $storage
     * @param  Option<ProjectLink>  $link
     * @return string
     */
    private static function machineNameOf(ProjectStorage $storage, Option $link): string
    {
        $machine = $link->filter(static fn (ProjectLink $linked): bool => $linked->folder->getOrElse('') === $storage->location)->flatMap(self::machineOf(...));

        return $machine->map(self::onMachine(...))->getOrElse(__('projects.reader.on_server'));
    }

    /**
     * The words for a folder on that machine.
     */
    private static function onMachine(string $machine): string
    {
        return __('projects.reader.on_machine', ['machine' => $machine]);
    }

    /**
     * The machine a confirmed link's folder is on.
     *
     * @param  ProjectLink  $link
     * @return Option<string>
     */
    private static function machineOf(ProjectLink $link): Option
    {
        return $link->machine;
    }

    /**
     * The reader with the line to run on the server while a folder waits for access there.
     */
    private static function withAccessLineOf(Project $project, RecordReaderData $reader): RecordReaderData
    {
        $isWaiting = $project->allStorages()->contains(static fn (ProjectStorage $storage): bool => $storage->awaitsAccess());

        if (! $isWaiting) {
            return $reader;
        }

        return $reader->withField(__('projects.reader.run_on_server'), self::ACCESS_LINE);
    }

    /**
     * The reader with where agents work on a linked folder: through a program on its machine, or the server, which needs a
     * repository it can reach or files you send.
     */
    private static function withAgentWorkOf(Project $project, RecordReaderData $reader): RecordReaderData
    {
        foreach ($project->findLink()->filter(self::isLinked(...)) as $link) {
            $machine = $link->machine->getOrElse('');
            $text = $link->keeps_files ? __('projects.reader.kept_on_machine', ['machine' => $machine]) : __('projects.reader.server_needs_files');

            return $reader->withField(__('projects.reader.agents'), $text);
        }

        return $reader;
    }

    /**
     * Whether the link is linked to a folder.
     */
    private static function isLinked(ProjectLink $link): bool
    {
        return $link->status->is(ProjectLinkStatus::Linked);
    }

    /**
     * The free space of the storage's disk; none while it is not measured.
     *
     * @param  ProjectStorage  $storage
     * @return Option<string>
     */
    private static function spaceOf(ProjectStorage $storage): Option
    {
        $isMeasured = $storage->free_bytes->isDefined() && $storage->total_bytes->isDefined();

        if (! $isMeasured) {
            return None::create();
        }

        $space = __('projects.reader.space', [
            'free' => Number::fileSize($storage->free_bytes->get()),
            'total' => Number::fileSize($storage->total_bytes->get()),
        ]);

        return new Some($space);
    }

    /**
     * Whether the project uses the files now, or else what the last inspection found.
     */
    private static function stateOf(ProjectStorage $storage, string $usedId): string
    {
        $isInUse = $storage->id === $usedId;

        if ($isInUse) {
            return __('projects.reader.in_use');
        }

        return $storage->status->label();
    }

    /**
     * The storage's id.
     */
    private static function idOf(ProjectStorage $storage): string
    {
        return $storage->id;
    }

    /**
     * The reader with the machine, folder and journal a link script reported, while they wait for the owner.
     */
    private static function withReportOf(Project $project, RecordReaderData $reader): RecordReaderData
    {
        foreach ($project->findLink()->filter(self::isReported(...)) as $link) {
            return $reader
                ->withField(__('projects.reader.reported_machine'), $link->report_machine->getOrElse(''))
                ->withField(__('projects.reader.reported_folder'), $link->report_folder->getOrElse(''))
                ->withField(__('projects.reader.reported_journal'), url('/'));
        }

        return $reader;
    }

    /**
     * Whether the link holds a report that waits for the owner.
     */
    private static function isReported(ProjectLink $link): bool
    {
        return $link->status->is(ProjectLinkStatus::Reported);
    }
}
