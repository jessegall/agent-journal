<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderLineData;
use App\Http\Data\ReaderNoticeData;
use App\Http\Data\RecordReaderData;
use App\Http\Data\UsageData;
use Domain\Projects\Enums\ProjectLinkStatus;
use Domain\Projects\Http\Dialogs\DeleteStorageDialog;
use Domain\Projects\Jobs\BackUpProjectStorage;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectBackup;
use Domain\Projects\Models\ProjectLink;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Models\StorageOperation;
use Illuminate\Support\Number;
use Spatie\LaravelData\Optional;

/**
 * A project as the reader beside its list shows it, built from the model.
 */
final class ProjectReaderData extends RecordReaderData
{
    /**
     * The line a user runs in the folder to open the journal there.
     */
    public const string OPEN_LINE = 'journal';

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
        $project->load(['link', 'storages', 'readySources', 'lastOperation', 'runningBackup', 'lastBackup']);

        $reader = self::titled($project->name)
            ->withIcon(Icon::Project)
            ->withMeta(__('projects.from_project.with_meta', ['number' => $project->number]));

        $reader = self::withLinkOf($project, $reader);

        $reader = self::withNoticesOf($project, $reader);

        $reader = self::withOpenLineOf($project, $reader);

        return self::withFoldersOf($project, $reader);
    }

    /**
     * The reader with the line that links a folder of the user's machine while its link waits, and the folder it is
     * linked to.
     */
    private static function withLinkOf(Project $project, RecordReaderData $reader): RecordReaderData
    {
        $withCommand = $project->linkCommand()
            ->map(static fn (string $command): RecordReaderData => $reader->withCopyableField(__('projects.reader_link_line'), $command))
            ->getOrElse($reader);

        return $withCommand->withFieldWhenSet(__('projects.reader_linked_folder'), $project->linkedFolder());
    }

    /**
     * The reader with a notice at the top for each copy of the files that went missing, changed or was refused, with
     * Reconnect, and for the last work on the files when it failed.
     */
    private static function withNoticesOf(Project $project, RecordReaderData $reader): RecordReaderData
    {
        $missing = $project->storages->filter(self::isReconnectable(...))->map(self::reconnectNoticeOf(...));
        $failed = self::failedWorkOf($project)->map(self::failureNoticeOf(...));

        return $reader->withNotices([...$missing->values()->all(), ...$failed]);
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

        $reason = $operation->outcome->getOrElse(__('projects.reader.notice.no_reason'));

        return ReaderNoticeData::danger($title, $reason, Optional::create());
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

        return $reader->withCopyableField(__('projects.reader_open_line'), self::OPEN_LINE);
    }

    /**
     * The reader with the project's files, the line to run on the server, where agents work and the link's report.
     */
    private static function withFoldersOf(Project $project, RecordReaderData $reader): RecordReaderData
    {
        $reader = self::withFilesOf($project, $reader);

        $reader = self::withAccessLineOf($project, $reader);

        return self::withAgentWorkOf($project, $reader);
    }

    /**
     * The reader with a section of the folders and volumes that hold the project's files and a section of its backups,
     * each when it has any, and when the last backup was made beside its state; a project without files or a link says how
     * to give it some.
     */
    private static function withFilesOf(Project $project, RecordReaderData $reader): RecordReaderData
    {
        $storages = $project->storages;

        if ($storages->isEmpty()) {
            return self::withoutFilesOf($project, $reader);
        }

        $link = Option::fromValue($project->link);

        $used = Option::fromValue($project->readySources->first());

        $lines = [];

        foreach ($storages as $storage) {
            $lines[] = self::lineOf($storage, $link, $used);
        }

        $backupLines = [
            ...self::failedWorkOf($project)->map(self::failedWorkLineOf(...)),
            ...Option::fromValue($project->runningBackup)->map(self::runningBackupLineOf(...)),
            ...Option::fromValue($project->lastBackup)->map(self::lastBackupLineOf(...)),
        ];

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
        foreach (Option::fromValue($project->lastBackup) as $backup) {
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
     * The last work on the files when it failed.
     *
     * @param  Project  $project
     * @return Option<StorageOperation>
     */
    private static function failedWorkOf(Project $project): Option
    {
        return Option::fromValue($project->lastOperation)->filter(self::hasFailed(...));
    }

    /**
     * Whether the work failed.
     */
    private static function hasFailed(StorageOperation $operation): bool
    {
        return $operation->hasFailed();
    }

    /**
     * The work on the files that failed, with the reason when it gave one.
     */
    private static function failedWorkLineOf(StorageOperation $operation): ReaderLineData
    {
        $label = $operation->type->failedLabel();

        foreach ($operation->outcome as $reason) {
            return ReaderLineData::withLineUnder($label, $reason);
        }

        return ReaderLineData::from(['text' => $label]);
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
        foreach ($operation->outcome as $waitsFor) {
            return $waitsFor;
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
     * @param  Option<ProjectStorage>  $used  the storage the project uses now
     * @return ReaderLineData
     */
    private static function lineOf(
        ProjectStorage $storage,
        Option $link = new None(),
        Option $used = new None(),
    ): ReaderLineData {
        $facts = [self::machineNameOf($storage, $link), self::stateOf($storage, $used)];

        $pieces = [implode(' · ', $facts)];

        foreach ($storage->note as $why) {
            $pieces[] = $why;
        }

        $values = [
            'text' => $storage->label(),
            'line' => implode(' ', $pieces),
            'usage' => self::spaceOf($storage)->getOrCall(Optional::create(...)),
        ];

        if ($storage->status->isReconnectable()) {
            $values['action'] = ProjectActionsData::reconnectActionOf($storage);
        }

        if ($storage->isDeletable()) {
            $values['action'] = PageActionData::dialog(
                __('projects.storage_delete_dialog.delete'),
                DialogReferenceData::forRecord(DeleteStorageDialog::class, $storage->id),
            );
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
    private static function machineNameOf(ProjectStorage $storage, Option $link = new None()): string
    {
        $machine = $link->filter(
            static fn (ProjectLink $linked): bool => $linked->folder->isSameAs(Option::fromValue($storage->location)),
        )->flatMap(self::machineOf(...));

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
        $isWaiting = $project->storages->contains(
            static fn (ProjectStorage $storage): bool => $storage->awaitsAccess(),
        );

        if (! $isWaiting) {
            return $reader;
        }

        return $reader->withCopyableField(__('projects.reader.run_on_server'), self::ACCESS_LINE);
    }

    /**
     * The reader with where agents work on a linked folder: through a driver on its machine, or the server, which needs a
     * repository it can reach or files you send.
     */
    private static function withAgentWorkOf(Project $project, RecordReaderData $reader): RecordReaderData
    {
        foreach (Option::fromValue($project->link)->filter(self::isLinked(...)) as $link) {
            return $reader->withField(__('projects.reader.agents'), self::agentWorkOf($link));
        }

        return $reader;
    }

    /**
     * Where agents work on the linked folder: on the machine that keeps the files, or on the server.
     */
    private static function agentWorkOf(ProjectLink $link): string
    {
        if ($link->keeps_files) {
            foreach ($link->machine as $machine) {
                return __('projects.reader.kept_on_machine', ['machine' => $machine]);
            }
        }

        if ($link->allowsAgents()) {
            return __('projects.reader.agents_allowed');
        }

        return __('projects.reader.server_needs_files');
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

        $space = __('projects.reader.space', [
            'free' => Number::fileSize($free),
            'total' => Number::fileSize($total),
        ]);

        $usage = UsageData::from([
            'label' => $space,
            'percent' => (int) round(($total - $free) / $total * 100),
        ]);

        return new Some($usage);
    }

    /**
     * Whether the project uses the files now, or else what the last inspection found.
     *
     * @param  ProjectStorage  $storage
     * @param  Option<ProjectStorage>  $used
     * @return string
     */
    private static function stateOf(ProjectStorage $storage, Option $used = new None()): string
    {
        $isInUse = $used->filter($storage->is(...))->isDefined();

        if ($isInUse) {
            return __('projects.reader.in_use');
        }

        return $storage->status->label();
    }
}
