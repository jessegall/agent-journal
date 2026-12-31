<?php

declare(strict_types=1);

namespace Domain\Projects\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Projects\Models\Project;
use Illuminate\Support\Number;
use Throwable;

/**
 * Thrown when a change to a project is refused.
 */
final class ProjectRefused extends DomainRefusal
{
    private const string FOLDER_LOCKED = 'project.folder_locked';

    /**
     * Who works in the folder; empty for any other refusal.
     *
     * @var list<string>
     */
    private array $holderNames = [];

    /**
     * The choice of executable preparation and private files belongs to the user.
     */
    public static function copySettingsUserOnly(): self
    {
        return new self('project.copy_settings_user_only', __('projects.copy.user_only'));
    }

    /**
     * Where the tests run is the choice of the project's own user, signed in.
     */
    public static function testsOwnerOnly(): self
    {
        return new self('project.tests_owner_only', __('projects.tests.owner_only'));
    }

    /**
     * A project bundle may only be made by its own user or their agents.
     */
    public static function bundleOwner(): self
    {
        return new self('project.bundle_owner', __('projects.bundle.owner'));
    }

    /**
     * The shell rules of the agent refuse the command it wants to run on the machine.
     */
    public static function commandNotAllowed(string $reason): self
    {
        return new self('project.command_not_allowed', $reason);
    }

    /**
     * The refusal of a link code that is not the one a project waits on, or that ran out.
     */
    public static function linkCodeRefused(): self
    {
        return new self('project.link_code_refused', __('projects.refused.link_code_refused'), 'code');
    }

    /**
     * The refusal of a folder of the server where the installation reaches projects only through volumes.
     */
    public static function hostFoldersUnavailable(): self
    {
        return new self('project.host_folders_unavailable', __('projects.refused.host_folders_unavailable'), 'folder');
    }

    /**
     * The refusal of a folder an agent gave where the server's folders cannot be used.
     */
    public static function folderRefusedToAgent(): self
    {
        return new self('project.host_folders_unavailable', __('projects.refused.host_folders_for_agents'), 'folder');
    }

    /**
     * The refusal of a new project whose Git repository could not be started in its volume.
     */
    public static function repositoryNotStarted(): self
    {
        return new self('project.repository_not_started', __('projects.refused.repository_not_started'));
    }

    /**
     * The refusal of a change to storage work that ended already.
     */
    public static function operationEnded(): self
    {
        return new self('project.operation_ended', __('projects.refused.operation_ended'));
    }

    /**
     * The refusal of new storage while the disk lacks the bytes.
     */
    public static function diskFull(int $missingBytes): self
    {
        return new self(
            'project.disk_full',
            __('projects.refused.disk_full', ['missing' => Number::fileSize($missingBytes)]),
        );
    }

    /**
     * The refusal to delete a project whose volumes hold work that is nowhere else, when no user agreed to lose it.
     */
    public static function lossNeedsUser(): self
    {
        return new self('project.loss_needs_user', __('projects.refused.loss_needs_user'));
    }

    /**
     * The refusal to cancel access to a folder the agents' Docker was given already.
     */
    public static function accessGiven(): self
    {
        return new self('project.access_given', __('projects.refused.access_given'));
    }

    /**
     * The refusal when the files could not all be copied into the volume.
     */
    public static function filesNotBrought(string $reason): self
    {
        return new self('project.files_not_brought', $reason);
    }

    /**
     * Refuses a request to make again a repository that did not fail.
     */
    public static function repositoryNotFailed(): self
    {
        return new self('project.repository_not_failed', __('projects.refused.repository_not_failed'));
    }

    /**
     * Refuses a request to retry an import that has not failed.
     */
    public static function importNotFailed(): self
    {
        return new self('project.import_not_failed', __('projects.refused.import_not_failed'));
    }

    /**
     * The import's source is gone.
     */
    public static function importSourceGone(): self
    {
        return new self('project.import_source_gone', __('projects.refused.import_source_gone'));
    }

    /**
     * The project could not be copied.
     */
    public static function copyFailed(): self
    {
        return new self('project.copy_failed', __('projects.refused.copy_failed'));
    }

    /**
     * The refusal when the volume does not hold the same files as the folder after the copy.
     */
    public static function copyDiffers(): self
    {
        return new self('project.copy_differs', __('projects.refused.copy_differs'));
    }

    /**
     * The refusal to move a folder while work goes on in it.
     */
    public static function folderBusy(): self
    {
        return new self('project.folder_busy', __('projects.refused.folder_busy'));
    }

    /**
     * The refusal of a checkout while the project has no folder or volume that was checked and found ready.
     */
    public static function sourceUnreachable(): self
    {
        return new self('project.source_unreachable', __('projects.refused.source_unreachable'));
    }

    /**
     * The refusal of a folder whose files could not be made, with why.
     *
     * @param  Option<string>  $reason
     * @return self
     */
    public static function sourceNotMade(Option $reason = new None()): self
    {
        $message = $reason->getOrElse(__('projects.refused.repository_not_started'));

        return new self('project.source_not_made', $message);
    }

    /**
     * The refusal to change an agent's folder while it runs a turn.
     */
    public static function agentWorking(): self
    {
        return new self('project.agent_working', __('projects.refused.agent_working'));
    }

    /**
     * The refusal of a backup of a folder with a Git LFS file that holds only its pointer.
     */
    public static function backupLfs(string $path): self
    {
        return new self('project.backup_lfs', __('projects.refused.backup_lfs', ['path' => $path]));
    }

    /**
     * The refusal of a backup of a folder with a submodule whose Git folder lies elsewhere.
     */
    public static function backupSubmodule(string $path): self
    {
        return new self('project.backup_submodule', __('projects.refused.backup_submodule', ['path' => $path]));
    }

    /**
     * The refusal of a backup that does not fit on the backups disk.
     */
    public static function backupNoCapacity(int $missingBytes): self
    {
        $missing = Number::fileSize($missingBytes);

        return new self(
            'project.backup_no_capacity',
            __('projects.refused.backup_no_capacity', ['missing' => $missing]),
        );
    }

    /**
     * The refusal of a backup the journal cannot write in its backups folder.
     */
    public static function backupFolderUnwritable(): self
    {
        return new self('project.backup_folder_unwritable', __('projects.refused.backup_folder_unwritable'));
    }

    /**
     * The refusal of a backup a file of which could not be saved.
     */
    public static function backupUnsaved(): self
    {
        return new self('project.backup_unsaved', __('projects.refused.backup_unsaved'));
    }

    /**
     * The refusal of an agent's start in a folder a backup is made of now.
     */
    public static function backupRunning(): self
    {
        return new self('project.backup_running', __('projects.refused.backup_running'));
    }

    /**
     * The refusal to delete a connected folder, or a volume whose files are not ready.
     */
    public static function storageNotDeletable(): self
    {
        return new self('project.storage_not_deletable', __('projects.refused.storage_not_deletable'));
    }

    /**
     * The refusal to delete a storage whose contents changed since its owner looked at them.
     */
    public static function filesChangedSinceLooked(): self
    {
        return new self('project.files_changed_since_looked', __('projects.refused.files_changed_since_looked'));
    }

    /**
     * The refusal to delete files that were not read lately.
     */
    public static function filesNotChecked(): self
    {
        return new self('project.files_not_checked', __('projects.refused.files_not_checked'));
    }

    /**
     * The refusal to switch a project to storage that is not a ready moved or restored volume.
     */
    public static function storageNotSwitchable(): self
    {
        return new self('project.storage_not_switchable', __('projects.refused.storage_not_switchable'));
    }

    /**
     * The refusal of a restore of a backup that cannot be opened whole.
     */
    public static function backupDamaged(): self
    {
        return new self('project.backup_damaged', __('projects.refused.backup_damaged'));
    }

    /**
     * The refusal of a restore of a backup whose key cannot be read.
     */
    public static function restoreKeyMissing(Throwable $cause): self
    {
        return new self('project.restore_key_missing', __('projects.refused.restore_key_missing'), previous: $cause);
    }

    /**
     * The refusal of a backup whose key could not be kept.
     */
    public static function backupKeyMissing(Throwable $cause): self
    {
        return new self('project.backup_key_missing', __('projects.refused.backup_key_missing'), previous: $cause);
    }

    /**
     * The refusal of letters another project has.
     */
    public static function lettersTaken(string $letters): self
    {
        return new self('project.letters_taken', __('projects.refused.letters_taken', ['letters' => $letters]));
    }

    /**
     * The named project is not there, or is another user's.
     */
    public static function projectNotFound(): self
    {
        return new self('project.not_found', __('projects.refused.project_not_found'));
    }

    /**
     * The commit a copy was to start at is not in the project's repository.
     */
    public static function commitNotFound(string $commit, string $project): self
    {
        return new self('project.commit_not_found', __('projects.refused.commit_not_found', [
            'commit' => substr($commit, 0, 7),
            'project' => $project,
        ]));
    }

    /**
     * The refusal of a child agent whose agent has no project folder in this turn.
     */
    public static function noCheckout(): self
    {
        return new self(
            'project.no_checkout',
            __('projects.refused.no_checkout'),
            nextStep: __('projects.prompts.refused.no_checkout'),
        );
    }

    /**
     * The refusal of a child agent of a terminal while the project has no files agents in a container can work with,
     * with the button on its page that gives them some; one whose repository is being cloned only has to wait.
     */
    public static function folderNotShared(Project $project): self
    {
        if ($project->runningClone()->isDefined()) {
            return new self('project.folder_not_shared', __('projects.refused.repository_cloning', [
                'project' => $project->name,
            ]));
        }

        return new self('project.folder_not_shared', __('projects.refused.folder_not_shared', [
            'project' => $project->name,
            'address' => route('projects.show', $project->id),
            'button' => self::filesButtonOf($project),
        ]));
    }

    /**
     * The refusal to clone the repository of a project that has none, or whose remote is a folder.
     */
    public static function noRepository(): self
    {
        return new self('project.no_repository', __('projects.refused.no_repository'));
    }

    /**
     * The refusal to clone the repository of a project whose files are on the server already.
     */
    public static function hasFiles(): self
    {
        return new self('project.has_files', __('projects.refused.has_files'));
    }

    /**
     * The refusal of an agent's start while its folder went missing or changed, so it never works in an empty folder.
     */
    public static function folderChanged(): self
    {
        return new self('project.folder_changed', __('projects.refused.folder_changed'));
    }

    /**
     * The refusal when the changed files of a checkout could not be read.
     */
    public static function changesUnread(): self
    {
        return new self('project.changes_unread', __('projects.refused.changes_unread'));
    }

    /**
     * The refusal of a folder while another actor writes in it, in a folder around it or inside it.
     */
    public static function folderLockedBy(string $holderName): self
    {
        $refusal = new self(self::FOLDER_LOCKED, __('projects.refused.folder_locked_by', ['name' => $holderName]));

        $refusal->holderNames = [$holderName];

        return $refusal;
    }

    /**
     * The name of who works in the folder; none for any other refusal.
     *
     * @return Option<string>
     */
    public function holderName(): Option
    {
        return Option::fromArraysValue($this->holderNames, 0);
    }

    /**
     * Whether another writer holds the folder.
     */
    public function isFolderLocked(): bool
    {
        return $this->refusal === self::FOLDER_LOCKED;
    }

    /**
     * The refusal of a separate copy of a folder without Git.
     */
    public static function noGit(): self
    {
        return new self('project.no_git', __('projects.refused.no_git'));
    }

    /**
     * The refusal of a separate copy of a repository without a commit.
     */
    public static function emptyRepository(): self
    {
        return new self('project.empty_repository', __('projects.refused.empty_repository'));
    }

    /**
     * The refusal of a copy that could not be prepared, with the reason the work that prepared it gave.
     *
     * @param  Option<string>  $reason
     * @return self
     */
    public static function checkoutFailed(Option $reason = new None()): self
    {
        $message = $reason->getOrElse(__('projects.refused.checkout_not_prepared'));

        return new self('project.checkout_failed', $message);
    }

    /**
     * The refusal to prepare a checkout again that did not fail.
     */
    public static function checkoutNotFailed(): self
    {
        return new self('project.checkout_not_failed', __('projects.refused.checkout_not_failed'));
    }

    /**
     * The refusal when Git could not read or copy the folder.
     */
    public static function checkoutNotPrepared(): self
    {
        return new self('project.checkout_not_prepared', __('projects.refused.checkout_not_prepared'));
    }

    /**
     * The refusal when a worktree could not be taken out of its project's repository.
     */
    public static function worktreeNotRemoved(): self
    {
        return new self('project.worktree_not_removed', __('projects.refused.worktree_not_removed'));
    }

    /**
     * The refusal to connect a folder the project has already.
     */
    public static function folderConnected(): self
    {
        return new self('project.folder_connected', __('projects.refused.folder_connected'));
    }

    /**
     * The refusal to connect the folder the project is linked to on the user's machine, which agents reach only from
     * there.
     */
    public static function folderLinked(): self
    {
        return new self('project.folder_linked', __('projects.refused.folder_linked'));
    }

    /**
     * A folder that is where it should be is reconnected.
     */
    public static function notReconnectable(): self
    {
        return new self('project.not_reconnectable', __('projects.refused.not_reconnectable'));
    }

    /**
     * The user of the machine does not let agents into the linked folder.
     */
    public static function folderAgentsNotAllowed(): self
    {
        return new self('project.folder_agents_not_allowed', __('projects.refused.folder_agents_not_allowed'));
    }

    /**
     * An agent uses a folder tool for a command it never gave.
     */
    public static function unknownFolderWork(): self
    {
        return new self(
            'project.unknown_folder_work',
            __('projects.refused.unknown_folder_work'),
            nextStep: __('projects.prompts.refused.unknown_folder_work'),
        );
    }

    /**
     * An agent works in a folder on a machine that gives no sign.
     */
    public static function machineOffline(): self
    {
        return new self('project.machine_offline', __('projects.refused.machine_offline'));
    }

    /**
     * Files are kept on a machine before a folder there is linked.
     */
    public static function notLinked(): self
    {
        return new self('project.not_linked', __('projects.refused.not_linked'));
    }

    /**
     * The refusal to send the files of a transfer whose preview is not ready, or whose files were sent already.
     */
    public static function transferNotReady(): self
    {
        return new self('project.transfer_not_ready', __('projects.refused.transfer_not_ready'));
    }

    /**
     * The refusal of files chosen from another file list than the one the preview was made of.
     */
    public static function transferListChanged(): self
    {
        return new self('project.transfer_list_changed', __('projects.refused.transfer_list_changed'));
    }

    /**
     * The refusal of a chosen file the preview does not send.
     */
    public static function transferPathUnknown(string $path): self
    {
        return new self(
            'project.transfer_path_unknown',
            __('projects.refused.transfer_path_unknown', ['path' => $path]),
        );
    }

    /**
     * The refusal to send files once the journal's own files changed since the preview.
     */
    public static function transferServerChanged(): self
    {
        return new self('project.transfer_server_changed', __('projects.refused.transfer_server_changed'));
    }

    /**
     * The refusal when the sent files did not arrive as they were on the machine.
     */
    public static function transferFilesDiffer(string $path): self
    {
        return new self(
            'project.transfer_files_differ',
            __('projects.refused.transfer_files_differ', ['path' => $path]),
        );
    }

    /**
     * The refusal to leave out the last file of a transfer.
     */
    public static function transferNothingChosen(): self
    {
        return new self('project.transfer_nothing_chosen', __('projects.refused.transfer_nothing_chosen'));
    }

    /**
     * The refusal when the project's remote could not be cloned for its first files on the journal.
     */
    public static function transferRemoteUnreachable(): self
    {
        return new self('project.transfer_remote_unreachable', __('projects.refused.transfer_remote_unreachable'));
    }

    /**
     * The refusal of a history that holds a private file, such as CLAUDE.local.md, or that is not a whole bundle.
     */
    public static function transferHistoryRefused(): self
    {
        return new self('project.transfer_history_refused', __('projects.refused.transfer_history_refused'));
    }

    /**
     * What the project's page calls the way to give its agents files: cloning its repository when it has one, else
     * sending those of the linked folder.
     */
    private static function filesButtonOf(Project $project): string
    {
        return match (true) {
            $project->cloneAddress()->isDefined() => __('projects.actions.clone'),
            $project->isLinked() => __('projects.send_files_dialog.open'),
            default => __('projects.page.ways.title'),
        };
    }
}
