<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Enums\Icon;
use App\Http\Data\ReaderLineData;
use App\Http\Data\ReaderNoticeData;
use App\Http\Data\RecordReaderData;
use App\Http\Data\UsageData;
use Domain\Projects\Dto\ProjectConnection;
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
use Spatie\LaravelData\Optional;

/**
 * A project as the reader beside its list shows it, built from the model.
 */
final class ProjectReaderData extends RecordReaderData
{
    /**
     * The access line.
     */
    private const string ACCESS_LINE = './scripts/folder-access.sh';

    /**
     * The project with its folder, and the line that links a folder of the user's machine while its link waits, or the
     * folder it is linked to.
     */
    public static function fromProject(Project $project): RecordReaderData
    {
        $reader = self::titled($project->name)
            ->withIcon(Icon::Project)
            ->withMeta(__('projects.from_project.with_meta', ['number' => $project->number]));

        $reader = self::withLinkOf($project, $reader);

        $reader = self::withNoticesOf($project, $reader);

        $reader = self::withOpenLineOf($project, $reader);

        return self::withFoldersOf($project, $reader);
    }

    /**
     * The reader with the line that links a folder of the user's machine while its link waits, the folder it is linked
     * to, and the link's state.
     */
    private static function withLinkOf(Project $project, RecordReaderData $reader): RecordReaderData
    {
        $linked = $reader
            ->withFieldWhenSet(__('projects.reader_link_line'), $project->linkCommand())
            ->withFieldWhenSet(__('projects.reader_linked_folder'), $project->linkedFolder());

        foreach ($project->linkStatus() as $status) {
            return $linked->withState($status->label(), $status->tone());
        }

        return $linked;
    }

    /**
     * The reader with a notice at the top for each copy of the files that went missing, changed or was refused, with
     * Reconnect, and for the last work on the files when it failed.
     */
    private static function withNoticesOf(Project $project, RecordReaderData $reader): RecordReaderData
    {
        $missing = $project->allStorages()->filter(self::isReconnectable(...))->map(self::reconnectNoticeOf(...));
        $failed = $project->findLastOperation()->filter(self::hasFailed(...))->map(self::failureNoticeOf(...));

        $notices = [
            ...$missing->values()->all(),
            ...$failed,
        ];

        return $reader->withNotices(array_values($notices));
    }

    /**
     * The notice of a copy of the files that went missing, changed or was refused, with Reconnect.
     */
    private static function reconnectNoticeOf(ProjectStorage $storage): ReaderNoticeData
    {
        $names = [
            'storage' => $storage->label(),
            'status' => $storage->status->label(),
        ];

        $title = __('projects.reader.notice.storage', $names);
        $reconnect = ProjectActionsData::reconnectActionOf($storage);

        return ReaderNoticeData::danger($title, __('projects.reader.notice.reconnect'), $reconnect);
    }

    /**
     * The notice of work on the files that failed, with why.
     */
    private static function failureNoticeOf(StorageOperation $operation): ReaderNoticeData
    {
        $title = $operation->type->failedLabel();

        return ReaderNoticeData::danger($title, $operation->outcome, Optional::create());
    }

    /**
     * Whether the copy of the files went missing, changed or was refused.
     */
    private static function isReconnectable(ProjectStorage $storage): bool
    {
        return $storage->status->isReconnectable();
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
     * The reader with a section of the folders and volumes that hold the project's files and a section of its backups,
     * each when it has any, and when the last backup was made beside its state; a project without files or a link says how
     * to give it some.
     */
    private static function withFilesOf(Project $project, RecordReaderData $reader): RecordReaderData
    {
        $storages = $project->allStorages();

        if ($storages->isEmpty()) {
            return self::withoutFilesOf($project, $reader);
        }

        $link = $project->findLink();

        $usedId = $project->firstReadySource()->map(self::idOf(...))->getOrElse('');

        $lines = [];

        foreach ($storages as $storage) {
            $lines[] = self::lineOf($storage, $link, $usedId);
        }

        $backupLines = array_values([
            ...$project->findLastOperation()->filter(self::hasFailed(...))->map(self::failedWorkLineOf(...)),
            ...$project->findRunningBackup()->map(self::runningBackupLineOf(...)),
            ...$project->findLastBackup()->map(self::lastBackupLineOf(...)),
        ]);

        $withFiles = $reader->withCountedSection(__('projects.reader.files'), $lines);
        $withLastBackup = self::withLastBackupOf($project, $withFiles);

        if ($backupLines === []) {
            return $withLastBackup;
        }

        return $withLastBackup->withSection(__('projects.reader.backups'), $backupLines);
    }

    /**
     * The reader of a project without files: a linked one waits for its folder; any other says how to give it some.
     */
    private static function withoutFilesOf(Project $project, RecordReaderData $reader): RecordReaderData
    {
        if ($project->isLinked()) {
            return $reader;
        }

        return $reader->withBody(self::noFilesLine());
    }

    /**
     * What a project without files says: the actions that give it a folder on the server or on the user's machine.
     */
    private static function noFilesLine(): string
    {
        return __('projects.reader.no_files', [
            'create' => __('projects.actions.make_place'),
            'connect' => __('projects.actions.connect'),
        ]);
    }

    /**
     * The reader with when the last backup was made beside its state, once there is one.
     */
    private static function withLastBackupOf(Project $project, RecordReaderData $reader): RecordReaderData
    {
        foreach ($project->findLastBackup() as $backup) {
            return $reader->withFact(__('projects.reader.last_backup', ['time' => $backup->created_at?->ago()]));
        }

        return $reader;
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
        return ReaderLineData::from(['text' => $operation->type->failedLabel(), 'line' => $operation->outcome]);
    }

    /**
     * The backup being made, with how far it came.
     */
    private static function runningBackupLineOf(StorageOperation $operation): ReaderLineData
    {
        return ReaderLineData::from([
            'text' => __('projects.reader.backup_running'),
            'line' => self::backupProgressOf($operation),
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
     * When the newest backup was made, with whether a restore of it was tested and where it lies under it, and Restore.
     */
    private static function lastBackupLineOf(ProjectBackup $backup): ReaderLineData
    {
        $testedNote = self::restoreTestOf($backup);
        $text = __('projects.reader.last_backup', ['time' => $backup->created_at?->ago()]);
        $line = "{$testedNote} {$backup->disk->label()}";
        $action = ProjectActionsData::restoreActionOf($backup);

        return ReaderLineData::withLineAndAction($text, $line, $action);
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
        ];

        $note = implode(' · ', $facts);

        $values = [
            'text' => $storage->label(),
            'line' => trim("{$note} {$storage->note}"),
            'usage' => self::spaceOf($storage)->getOrCall(Optional::create(...)),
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
     * How full the storage's disk is, with its free space; none while it is not measured.
     *
     * @param  ProjectStorage  $storage
     * @return Option<UsageData>
     */
    private static function spaceOf(ProjectStorage $storage): Option
    {
        $isMeasured = $storage->free_bytes->isDefined() && $storage->total_bytes->getOrElse(0) > 0;

        if (! $isMeasured) {
            return None::create();
        }

        $free = $storage->free_bytes->get();
        $total = $storage->total_bytes->get();

        $space = __('projects.reader.space', ['free' => Number::fileSize($free), 'total' => Number::fileSize($total)]);

        return new Some(UsageData::from(['fraction' => ($total - $free) / $total, 'label' => $space]));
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
