<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\PageComponentData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Domain\Projects\Commands\CancelFolderAccess\CancelFolderAccessCommand;
use Domain\Projects\Commands\ChangeProjectDocker\ChangeProjectDockerCommand;
use Domain\Projects\Commands\ChangeProjectTests\ChangeProjectTestsCommand;
use Domain\Projects\Commands\CopyProjectStorage\CopyProjectStorageCommand;
use Domain\Projects\Commands\CreateProjectBackup\CreateProjectBackupCommand;
use Domain\Projects\Commands\CreateProjectStorage\CreateProjectStorageCommand;
use Domain\Projects\Commands\KeepLinkedFiles\KeepLinkedFilesCommand;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Commands\ReconnectProjectStorage\ReconnectProjectStorageCommand;
use Domain\Projects\Commands\RequestFolderAccess\RequestFolderAccessCommand;
use Domain\Projects\Commands\RestoreProjectBackup\RestoreProjectBackupCommand;
use Domain\Projects\Commands\RetryProjectRepository\RetryProjectRepositoryCommand;
use Domain\Projects\Commands\StartStorageInspection\StartStorageInspectionCommand;
use Domain\Projects\Commands\StopFolderAgents\StopFolderAgentsCommand;
use Domain\Projects\Commands\SwitchProjectStorage\SwitchProjectStorageCommand;
use Domain\Projects\Commands\UnlinkProjectFolder\UnlinkProjectFolderCommand;
use Domain\Projects\Commands\UnlinkProjectStorage\UnlinkProjectStorageCommand;
use Domain\Projects\Enums\DockerAction;
use Domain\Projects\Enums\TestsRunOn;
use Domain\Projects\Http\Dialogs\CloneRepositoryDialog;
use Domain\Projects\Http\Dialogs\DeleteProjectDialog;
use Domain\Projects\Http\Dialogs\DeleteStorageDialog;
use Domain\Projects\Http\Dialogs\GetFilesDialog;
use Domain\Projects\Http\Dialogs\ProjectDockerDialog;
use Domain\Projects\Http\Dialogs\SendFilesDialog;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectBackup;
use Domain\Projects\Models\ProjectLink;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Resources\ProjectResource;

/**
 * A project's actions, in its list item's menu and on its page, built from the model.
 */
final class ProjectActionsData extends RecordActionsData
{
    /**
     * What draws the field that takes a folder of the machine.
     */
    private const string FOLDER_FIELD = 'components/form/FolderField';

    /**
     * Checking its files, connecting a folder of the server or linking one of the user's machine while it has none, the actions on its folders, then deleting it.
     */
    public static function fromProject(Project $project): self
    {
        $project->loadMissing(['link', 'storages', 'readySources']);

        $files = self::of(self::filesActionsOf($project, self::inspectionOf($project)));
        $actions = self::withFolderFormsOf($project, $files, self::linkActionOf($project));

        $withStorages = self::withStorageActionsOf($project, $actions);
        $withDocker = $withStorages->withAction(self::dockerSwitchOf($project));

        return self::withPageDialogsOf($project, self::withFilesWorkOf($project, $withDocker));
    }

    /**
     * The actions with Connect folder and Link folder, while the project has no folder.
     */
    private static function withFolderFormsOf(Project $project, self $actions, PageActionData $link): self
    {
        if ($project->hasFolder()) {
            return $actions;
        }

        return $actions
            ->withForm(__('projects.actions.connect'), self::connectFormOf($project))
            ->withAction($link);
    }

    /**
     * The actions with those that open a dialog: sending and getting files while a folder of the
     * user's machine is linked, and the delete.
     */
    private static function withPageDialogsOf(Project $project, self $actions): self
    {
        $delete = self::deleteActionOf($project);

        $docker = PageActionData::dialog(
            __('projects.docker.title'),
            DialogReferenceData::forRecord(ProjectDockerDialog::class, $project->id),
        );

        if (! $project->isLinked()) {
            return $actions->withAction($docker)->withDeleteAction($delete);
        }

        return $actions
            ->withAction($docker)
            ->withAction(self::sendActionOf($project))
            ->withAction(self::getActionOf($project))
            ->withDeleteAction($delete);
    }

    /**
     * Checking the project's files.
     */
    public static function inspectionOf(Project $project): PageActionData
    {
        return PageActionData::ofCommand(
            __('projects.actions.check_files'),
            StartStorageInspectionCommand::class,
            $project->id,
            ['notice' => __('projects.actions.checking_files')],
        );
    }

    /**
     * Linking a folder of the user's machine.
     */
    public static function linkActionOf(Project $project): PageActionData
    {
        return PageActionData::post(__('projects.actions.link'), route('projects.link', $project->id));
    }

    /**
     * Connecting a folder of the server, which opens the form that takes it.
     */
    public static function connectActionOf(Project $project): PageActionData
    {
        $form = DialogReferenceData::to(RequestFolderAccessCommand::class)->withRecord($project->id);

        return PageActionData::dialog(__('projects.actions.connect'), $form);
    }

    /**
     * Cloning the project's repository, on the branch chosen in its dialog.
     */
    public static function cloneActionOf(Project $project): PageActionData
    {
        return PageActionData::dialog(
            __('projects.actions.clone'),
            DialogReferenceData::forRecord(CloneRepositoryDialog::class, $project->id),
        );
    }

    /**
     * Sending files from the linked folder to the journal.
     */
    public static function sendActionOf(Project $project): PageActionData
    {
        return PageActionData::dialog(
            __('projects.send_files_dialog.open'),
            DialogReferenceData::forRecord(SendFilesDialog::class, $project->id),
        );
    }

    /**
     * Getting files from the journal into the linked folder.
     */
    public static function getActionOf(Project $project): PageActionData
    {
        return PageActionData::dialog(
            __('projects.get_files_dialog.open'),
            DialogReferenceData::forRecord(GetFilesDialog::class, $project->id),
        );
    }

    /**
     * Deleting the project, which first shows what is lost with it.
     */
    public static function deleteActionOf(Project $project): PageActionData
    {
        return PageActionData::dialog(
            __('core.frontend.words.delete'),
            DialogReferenceData::forRecord(DeleteProjectDialog::class, $project->id),
        );
    }

    /**
     * Deleting a copy of the files, which first shows what is lost with it.
     */
    public static function deleteStorageActionOf(ProjectStorage $storage): PageActionData
    {
        return PageActionData::dialog(
            __('core.frontend.words.delete'),
            DialogReferenceData::forRecord(DeleteStorageDialog::class, $storage->id),
        );
    }

    /**
     * The actions with Cancel for each folder that waits for access, and Reconnect for each that went missing, changed or was
     * refused.
     */
    private static function withStorageActionsOf(Project $project, self $actions): self
    {
        $withStorageActions = $actions;

        foreach ($project->storages as $storage) {
            if ($storage->awaitsAccess()) {
                $withStorageActions = $withStorageActions->withAction(self::cancelActionOf($project, $storage));
            }

            if ($storage->status->isReconnectable()) {
                $reconnectForm = self::reconnectFormOf($project, $storage);
                $withStorageActions = $withStorageActions->withForm(__('projects.actions.reconnect'), $reconnectForm);
            }

            if ($storage->isUnlinkable()) {
                $withStorageActions = $withStorageActions->withAction(self::unlinkActionOf($project, $storage));
            }

            if ($storage->isSwitchable()) {
                $withStorageActions = $withStorageActions->withAction(self::switchActionOf($project, $storage));
            }
        }

        return $withStorageActions;
    }

    /**
     * The form that connects a folder of the server to the project.
     */
    private static function connectFormOf(Project $project): CreationFormData
    {
        $url = ReaderActionAddress::of(RequestFolderAccessCommand::class, $project->id, [
            'notice' => __('projects.actions.folder_connected'),
        ]);

        $field = self::folderFieldOf(__('projects.actions.folder_placeholder'));

        return CreationFormData::of(
            DialogReferenceData::to(RequestFolderAccessCommand::class),
            __('projects.actions.connect'),
            [$field],
            __('projects.actions.connect_submit'),
            $url,
        );
    }

    /**
     * The field for a folder, with the folder it starts with when there is one.
     *
     * @param  string  $placeholder
     * @param  Option<string>  $folder
     * @return CreationFieldData
     */
    private static function folderFieldOf(string $placeholder, Option $folder = new None()): CreationFieldData
    {
        return CreationFieldData::drawnBy(
            'folder',
            __('projects.actions.folder_label'),
            PageComponentData::ofPage(self::class, self::FOLDER_FIELD),
            $placeholder,
            $folder,
        );
    }

    /**
     * Making the repository that could not be made once more.
     */
    public static function retryRepositoryActionOf(Project $project): PageActionData
    {
        return PageActionData::ofCommand(
            __('projects.reader.notice.try_again'),
            RetryProjectRepositoryCommand::class,
            $project->id,
            ['notice' => __('projects.reader.notice.trying_again')],
        );
    }

    /**
     * Cancelling the request for access to a folder.
     */
    public static function cancelActionOf(Project $project, ProjectStorage $storage): PageActionData
    {
        return PageActionData::ofCommand(
            __('projects.actions.cancel_access'),
            CancelFolderAccessCommand::class,
            $project->id,
            [
                'storage' => $storage->id,
                'notice' => __('projects.actions.access_cancelled'),
            ],
        );
    }

    /**
     * Run beside the agent while its tests may go to the owner's machines, and Run on your machines while they may not.
     */
    public static function testsSwitchOf(Project $project): PageActionData
    {
        $isBeside = $project->tests_run_on->is(TestsRunOn::BesideAgent);
        $next = $isBeside ? TestsRunOn::YourMachines : TestsRunOn::BesideAgent;
        $label = $isBeside ? __('projects.tests.use_machines') : __('projects.tests.stay_beside');

        return PageActionData::ofCommand($label, ChangeProjectTestsCommand::class, $project->id, [
            'runsOn' => $next->value,
        ]);
    }

    /**
     * Turn off Docker while the project's agents may use their folder's own Docker, Turn on Docker while they may not.
     */
    public static function dockerSwitchOf(Project $project): PageActionData
    {
        if ($project->is_docker_allowed) {
            $offLabel = __('projects.actions.turn_off_docker');
            $offNotice = __('projects.actions.docker_turned_off');

            return self::dockerChangeOf($project, DockerAction::Disable, $offLabel, $offNotice);
        }

        $onLabel = __('projects.actions.turn_on_docker');
        $onNotice = __('projects.actions.docker_turned_on');

        return self::dockerChangeOf($project, DockerAction::Enable, $onLabel, $onNotice);
    }

    /**
     * The action that changes the project's Docker and shows the notice.
     */
    private static function dockerChangeOf(
        Project $project,
        DockerAction $action,
        string $label,
        string $notice,
    ): PageActionData {
        return PageActionData::ofCommand($label, ChangeProjectDockerCommand::class, $project->id, [
            'action' => $action->value,
            'notice' => $notice,
        ]);
    }

    /**
     * Unlinking a folder, once its question is confirmed.
     */
    public static function unlinkActionOf(Project $project, ProjectStorage $storage): PageActionData
    {
        $label = __('projects.actions.unlink', ['folder' => basename($storage->location)]);

        $values = [
            'storage' => $storage->id,
            'notice' => __('projects.actions.unlinking'),
        ];

        return PageActionData::ofCommand(
            $label,
            UnlinkProjectStorageCommand::class,
            $project->id,
            $values,
        )->withConfirm(__('projects.actions.unlink_question'));
    }

    /**
     * The actions with Back up for a project whose files are ready, and with Move when they are in a folder: files in a
     * volume are on the server's storage already.
     */
    private static function withFilesWorkOf(Project $project, self $actions): self
    {
        if ($project->readySources->isEmpty()) {
            return $actions;
        }

        $withBackup = $actions->withAction(self::backUpActionOf($project));

        if ($project->hasFilesInVolume()) {
            return $withBackup;
        }

        return $withBackup->withAction(self::moveActionOf($project));
    }

    /**
     * Moving the project's current files into a new volume, which it uses once you choose them.
     */
    public static function moveActionOf(Project $project): PageActionData
    {
        return PageActionData::ofCommand(__('projects.actions.move'), CopyProjectStorageCommand::class, $project->id, [
            'notice' => __('projects.actions.moving'),
        ]);
    }

    /**
     * Using the files of a moved or restored volume as the project's current ones, once its question is confirmed.
     */
    public static function switchActionOf(Project $project, ProjectStorage $storage): PageActionData
    {
        $label = __('projects.actions.use_files', ['files' => basename($storage->label())]);

        $values = [
            'storage' => $storage->id,
            'notice' => __('projects.actions.files_used'),
        ];

        $switch = PageActionData::ofCommand($label, SwitchProjectStorageCommand::class, $project->id, $values);

        return $switch->withConfirm(__('projects.actions.use_files_question'));
    }

    /**
     * Backing up the project's files.
     */
    public static function backUpActionOf(Project $project): PageActionData
    {
        return PageActionData::ofCommand(
            __('projects.actions.back_up'),
            CreateProjectBackupCommand::class,
            $project->id,
            ['notice' => __('projects.actions.backing_up')],
        );
    }

    /**
     * Restore on the backup's line, once its question is confirmed: it restores beside the current files.
     */
    public static function restoreActionOf(ProjectBackup $backup): PageActionData
    {
        $values = [
            'backup' => $backup->id,
            'notice' => __('projects.actions.restoring'),
        ];

        $restore = PageActionData::ofCommand(
            __('projects.actions.restore'),
            RestoreProjectBackupCommand::class,
            $backup->project_id,
            $values,
        );

        return $restore->withConfirm(__('projects.actions.restore_question'));
    }

    /**
     * Reconnect on the folder's line, which opens the form that takes the folder again.
     */
    public static function reconnectActionOf(ProjectStorage $storage): PageActionData
    {
        $dialog = self::reconnectDialogOf($storage)->withRecord($storage->project_id);

        return PageActionData::dialog(__('projects.actions.reconnect'), $dialog);
    }

    /**
     * The dialog that takes the folder again.
     */
    private static function reconnectDialogOf(ProjectStorage $storage): DialogReferenceData
    {
        return DialogReferenceData::to(ReconnectProjectStorageCommand::class)->for($storage->id);
    }

    /**
     * The form that takes a folder again, filled with the path it had.
     */
    private static function reconnectFormOf(Project $project, ProjectStorage $storage): CreationFormData
    {
        $url = ReaderActionAddress::of(ReconnectProjectStorageCommand::class, $project->id, [
            'storage' => $storage->id,
            'notice' => __('projects.actions.folder_reconnected'),
        ]);

        $field = self::folderFieldOf($storage->location, Option::fromValue($storage->location));

        return CreationFormData::of(
            self::reconnectDialogOf($storage),
            __('projects.actions.reconnect'),
            [$field],
            __('projects.actions.reconnect_submit'),
            $url,
        );
    }

    /**
     * Making a volume for the files of a project that has no folder.
     */
    public static function storageActionOf(Project $project): PageActionData
    {
        return PageActionData::ofCommand(
            __('projects.actions.make_place'),
            CreateProjectStorageCommand::class,
            $project->id,
            ['notice' => __('projects.actions.making_place')],
        );
    }

    /**
     * The actions on the project's files: inspecting them, and making a volume for them while the project has no place for them.
     *
     * @param  Project  $project
     * @param  PageActionData  $inspection
     * @return list<PageActionData>
     */
    private static function filesActionsOf(Project $project, PageActionData $inspection): array
    {
        $hasStorage = $project->folderLocation()->isDefined() || $project->hasVolumeStorages();

        $keepFiles = self::keepFilesActionOf($project);

        $linkActions = [
            ...$keepFiles,
            ...self::stopAgentsActionOf($project),
            ...self::unlinkFolderActionOf($project),
        ];

        if (! $hasStorage && $keepFiles->isEmpty()) {
            return [$inspection, self::storageActionOf($project), ...$linkActions];
        }

        return [$inspection, ...$linkActions];
    }

    /**
     * Keeping the files on the user's machine; none once the linked folder keeps them, or without one.
     *
     * @param  Project  $project
     * @return Option<PageActionData>
     */
    public static function keepFilesActionOf(Project $project): Option
    {
        return self::linkOf($project)
            ->filterNot(static fn (ProjectLink $link): bool => $link->keeps_files)
            ->map(static fn (): PageActionData => self::linkButtonOf(
                $project,
                KeepLinkedFilesCommand::class,
                __('projects.actions.keep_files'),
                __('projects.actions.files_kept'),
            ));
    }

    /**
     * Ending the work of agents in the linked folder; none while they may not work there.
     *
     * @param  Project  $project
     * @return Option<PageActionData>
     */
    public static function stopAgentsActionOf(Project $project): Option
    {
        return self::linkOf($project)
            ->filter(static fn (ProjectLink $link): bool => $link->allowsAgents())
            ->map(static fn (): PageActionData => self::linkButtonOf(
                $project,
                StopFolderAgentsCommand::class,
                __('projects.actions.stop_agents'),
                __('projects.actions.agents_stopped'),
            ));
    }

    /**
     * Unlinking the linked folder; none while the project's files lie in a folder of this server.
     *
     * @param  Project  $project
     * @return Option<PageActionData>
     */
    public static function unlinkFolderActionOf(Project $project): Option
    {
        return self::linkOf($project)
            ->filter(static fn (): bool => $project->folderLocation()->isEmpty())
            ->map(static fn (): PageActionData => self::linkButtonOf(
                $project,
                UnlinkProjectFolderCommand::class,
                __('projects.actions.unlink_folder'),
                __('projects.actions.folder_unlinked'),
            ));
    }

    /**
     * The project's link once it is linked to a folder.
     *
     * @param  Project  $project
     * @return Option<ProjectLink>
     */
    private static function linkOf(Project $project): Option
    {
        return Option::fromValue($project->link)->filter(static fn (ProjectLink $link): bool => $link->isLinked());
    }

    /**
     * The button that has the command change the link the page shows, and says the notice once it did.
     *
     * @param  Project  $project
     * @param  class-string<ProjectCommand<ProjectResource>>  $command
     * @param  string  $label
     * @param  string  $notice
     * @return PageActionData
     */
    private static function linkButtonOf(
        Project $project,
        string $command,
        string $label,
        string $notice,
    ): PageActionData {
        return PageActionData::ofCommand($label, $command, $project->id, [
            'codeExpiresAt' => $project->linkCodeExpiresAt(),
            'notice' => $notice,
        ]);
    }
}
