<?php

declare(strict_types=1);

return [
    // ----------[ Domain ]----------

    'domain.label' => 'Projects',

    // ----------[ Agents Reader Extension ]----------

    'agents_reader_extension.line' => ':folder :branch · :state',
    'agents_reader_extension.not_writing' => 'Not editing',
    'agents_reader_extension.section' => 'Agents working here',
    'agents_reader_extension.unknown_agent' => 'An agent',
    'agents_reader_extension.writing' => 'Editing files',

    // ----------[ Frontend ]----------

    'frontend.checkout.checkout_changes_dialog.close' => 'Close',
    'frontend.checkout.checkout_changes_dialog.nothing_changed' => 'Nothing changed since the last commit.',
    'frontend.checkout.checkout_changes_dialog.reading' => 'Loading changed files…',
    'frontend.checkout.checkout_changes_dialog.title' => 'Changed files',
    'frontend.transfer.transfer_dialog.close' => 'Close',
    'frontend.transfer.transfer_dialog.copied' => 'Copied',
    'frontend.transfer.transfer_dialog.copy' => 'Copy',
    'frontend.transfer.transfer_dialog.reading' => 'Reading the files…',
    'frontend.transfer.transfer_dialog.unsupported' => 'Cannot be moved',

    // ----------[ Checkout Changes Dialog ]----------

    'checkout_changes_dialog.review' => 'Review',

    // ----------[ Instructions ]----------

    'instructions.project_folder' => 'The folder the agent finds its project in',
    'instructions.project_name' => 'The name of the project the agent works in',

    // ----------[ Checkout Card ]----------

    'checkout_card.label' => 'Folder in :name',
    'checkout_card.mode.project_folder' => 'Project folder',
    'checkout_card.mode.separate_copy' => 'Separate copy',
    'checkout_card.status.ended' => 'Ended',
    'checkout_card.status.failed' => 'Failed',
    'checkout_card.status.preparing' => 'Preparing',
    'checkout_card.status.ready' => 'Ready',

    // ----------[ Checkout Menu ]----------

    'checkout_menu.switched' => 'Folder changed. The agent will use it once it is ready.',
    'checkout_menu.use_project_folder' => 'Use project folder',
    'checkout_menu.use_separate_copy' => 'Use separate copy',

    // ----------[ Refused ]----------

    'refused.folder_preparing' => 'The folder is still being prepared. The agent starts when it is ready.',
    'refused.agent_working' => 'This agent is working now. Change its folder once its turn has ended.',
    'refused.link_code_refused' => 'This link has expired or was already used. Create a new one on the project page.',
    'refused.operation_ended' => 'This task has already finished.',
    'refused.disk_full' => 'Not enough disk space. :missing more is needed. Free some space under Unused files.',
    'refused.loss_needs_user' => 'This project has unsaved work that would be lost. Review and confirm the delete on the project page.',
    'refused.nothing_reported' => 'No folder needs confirmation.',
    'refused.copy_differs' => 'The copy does not match the folder, so the project keeps using the folder. It will try again later.',
    'refused.copy_failed' => 'Copying failed, so the project keeps using the folder. It will try again later.',
    'refused.folder_busy' => 'An agent is working in this folder. It will be moved later.',
    'refused.source_unreachable' => 'Agents cannot reach this project\'s folder yet. Connect a folder or check its files, then try again.',
    'refused.changes_unread' => 'The changed files of this folder could not be read. Try again.',
    'refused.backup_key_missing' => 'The backup could not be saved because its encryption key could not be stored. Check the credentials service and try again.',
    'refused.backup_running' => 'A backup of this folder is running. Try again when it finishes.',
    'refused.backup_damaged' => 'This backup is damaged and cannot be restored. Make a new backup.',
    'refused.restore_key_missing' => 'This backup cannot be restored because its encryption key is unreadable.',
    'refused.storage_not_deletable' => 'Only a separate copy that is ready can be deleted. A connected folder cannot.',
    'refused.files_changed_since_looked' => 'The files changed since you opened this. Nothing was deleted. Review again and retry.',
    'refused.storage_not_switchable' => 'Only a ready copy can be used as the project\'s files.',
    'refused.backup_lfs' => ':path is a Git LFS file that has not been downloaded, so it cannot be backed up. Run git lfs pull and try again.',
    'refused.backup_no_capacity' => 'Not enough disk space for the backup. :missing more is needed.',
    'refused.backup_submodule' => 'The submodule :path stores its Git data outside the project, so it cannot be backed up. Run git submodule absorbgitdirs and try again.',
    'refused.backup_folder_unwritable' => 'The journal cannot write in its backups folder. Run the update again, or give the folder to the user the agents\' Docker runs as.',
    'refused.backup_unsaved' => 'A file could not be saved, so no backup was made. Try again.',
    'refused.transfer_files_differ' => ':path did not arrive as it is on your machine, so the project keeps its files. Send again.',
    'refused.transfer_history_refused' => 'The history was not sent: it holds a private file such as CLAUDE.local.md, also in an older commit. Send the files without the history.',
    'refused.transfer_list_changed' => 'Your files changed since you looked. Look again before you send.',
    'refused.transfer_nothing_chosen' => 'At least one file stays chosen. To move nothing, close the window.',
    'refused.transfer_not_ready' => 'This transfer cannot send files now. Look at your files again.',
    'refused.transfer_remote_unreachable' => 'The journal could not get the project from its repository. Make the repository public over HTTPS, or send all files.',
    'refused.transfer_path_unknown' => ':path is not among the files to send. Look again and choose from the list.',
    'refused.transfer_server_changed' => 'The files on the journal changed since you looked. Look again before you send.',
    'refused.folder_changed' => 'This agent\'s folder is missing or has changed, so it cannot start. Reconnect or restore it on the project page.',
    'refused.folder_locked_by' => ':name is working in this folder. Use a separate copy, or wait until it is done.',
    'refused.no_git' => 'This folder is not a Git repository, so it cannot be copied separately. Run git init and make a first commit, or use the project folder.',
    'refused.empty_repository' => 'This repository has no commits yet, so it cannot be copied separately. Make a first commit, or use the project folder.',
    'refused.checkout_not_prepared' => 'Git could not prepare this folder. Try again in a moment.',
    'refused.folder_connected' => 'This folder is already connected to the project.',
    'refused.folder_linked' => 'This folder is linked on your machine, so agents reach it only through a program in a terminal there.',
    'refused.access_given' => 'This folder is already shared with the server. Unlink it to remove access.',
    'refused.not_reconnectable' => 'This folder is fine. Only a missing or changed folder can be reconnected.',
    'refused.not_linked' => 'No folder on your machine is linked yet.',

    // ----------[ Running Storage Work ]----------

    'running_storage_work.line' => ':type running in project :number',

    // ----------[ Filters ]----------

    'filters.unused_files.label.all' => 'All',
    'filters.unused_files.label.lost' => 'Unsaved work',
    'filters.unused_files.label.remakeable' => 'Can be recreated',
    'filters.unused_files.label.unrecognised' => 'Unknown',

    // ----------[ Volume Fault ]----------

    'volume_fault.label.agent_deleted' => 'This agent is deleted. Review its files before deleting.',
    'volume_fault.label.not_current' => 'Contains unsaved work. Review it on the project page before deleting.',
    'volume_fault.label.left_after_work' => 'Leftover from finished work. Removed automatically after the waiting period.',
    'volume_fault.label.not_recorded' => 'No project uses it',
    'volume_fault.label.other_labels' => 'Does not match its project',

    // ----------[ Settings ]----------

    'settings.description.remakeable_volume_days' => 'Copies the journal can make again are removed after this many days. Files with unsaved work are never removed by themselves.',
    'settings.label.remakeable_volume_days' => 'Keep files that can be made again for',
    'settings.unit.days' => 'days',

    // ----------[ Pages ]----------

    'pages.add_project.another_label' => 'Add another project',
    'pages.add_project.done_label' => 'Done',
    'pages.deleted_projects.title' => 'Backups of deleted projects',
    'pages.deleted_projects.item' => ':name (project :number)',
    'pages.deleted_projects.backups' => '{0} No backups|{1} 1 backup, :time|[2,*] :count backups, latest :time',
    'pages.deleted_projects.restore' => 'Restore as a new project',
    'pages.deleted_projects.restore_question' => 'Restore the latest backup as a new project? Connect its folders again afterwards.',
    'pages.deleted_projects.restoring' => 'Restoring backup…',
    'pages.deleted_projects.empty_notice.title' => 'No backups of deleted projects',
    'pages.deleted_projects.empty_notice.text' => 'Backups of deleted projects appear here.',
    'pages.unused_files.leftovers' => 'Still being cleaned up after a delete: :projects.',
    'pages.unused_files.leftover' => ':name (project :number)',
    'pages.setups.connect.line' => 'Where is your project?',
    'pages.setups.connect.title.connect_a_project' => 'Connect a project',
    'pages.setups.connect.title.connect_another_project' => 'Connect another project',
    'pages.setups.connected.another_label' => 'Connect another project',
    'pages.setups.connected.line' => 'Agents can now work on it.',
    'pages.setups.connected.primary.label' => 'Continue',
    'pages.setups.connected.title' => 'Project connected',
    'pages.setups.folder' => 'Folders in :home_folder',
    'pages.setups.folder.bridge_note' => 'Turn on the system bridge in the installer to let the journal show your folders here.',
    'pages.setups.folder.cancel_label' => 'Cancel',
    'pages.setups.folder.empty_text' => 'No folders inside',
    'pages.setups.folder.line' => 'Select the folder your project is in.',
    'pages.setups.folder.loading_text' => 'Loading folders',
    'pages.setups.folder.no_chosen_text' => 'No folder chosen yet',
    'pages.setups.folder.options.line.pick_your_projects' => 'Pick your project\'s folder on this machine.',
    'pages.setups.folder.options.line.run_one_command' => 'Run one command in your project\'s folder.',
    'pages.setups.folder.options.title.choose_a_folder' => 'Choose a folder',
    'pages.setups.folder.options.title.run_one_command' => 'Run one command',
    'pages.setups.folder.picker_title' => 'Choose a folder',
    'pages.setups.folder.search_label' => 'Search folders',
    'pages.setups.folder.select_label' => 'Choose',
    'pages.setups.folder.title' => 'Choose a folder',
    'pages.setups.folder.try_again_label' => 'Try again',
    'pages.setups.local.bridge_note' => 'Turn on the system bridge in the installer to let the journal show your folders here.',
    'pages.setups.local.command_line' => 'Run this in your project\'s folder:',
    'pages.setups.local.continue_label' => 'Continue',
    'pages.setups.local.copied_label' => 'Copied',
    'pages.setups.local.copy_label' => 'Copy',
    'pages.setups.local.ended_text' => 'Make a new command and run it in your project\'s folder.',
    'pages.setups.local.ended_title' => 'This command no longer works',
    'pages.setups.local.expires_label' => 'Expires at',
    'pages.setups.local.line' => 'Agents work directly in your folder. Nothing is copied.',
    'pages.setups.local.new_command_label' => 'New command',
    'pages.setups.local.reported_text' => 'Link :folder on :machine to this project?',
    'pages.setups.local.reported_title' => 'Confirm the folder',
    'pages.setups.local.step_lines.agents_run_in' => 'Agents run in your project\'s folder.',
    'pages.setups.local.step_lines.they_use_your' => 'They use your Claude Code or Codex login.',
    'pages.setups.local.step_lines.your_machine_must' => 'Your machine must be on while they work.',
    'pages.setups.local.title' => 'Local project',
    'pages.setups.local.waiting_label' => 'Waiting for you to run the command',
    'pages.setups.ready.line' => 'You can add more projects anytime from Projects.',
    'pages.setups.ready.primary.label' => 'Finish setup',
    'pages.setups.ready.title' => 'You\'re ready',
    'pages.unused_files.title' => 'Unused files',
    'pages.unused_files.check' => 'Check now',
    'pages.unused_files.checking' => 'Checking the storage.',
    'pages.unused_files.empty_notice.title' => 'Nothing to review',
    'pages.unused_files.empty_notice.text' => 'Storage no project uses appears here. Only storage that can be recreated is removed automatically.',

    // ----------[ Actions ]----------

    'actions.move' => 'Move to server storage',
    'actions.moving' => 'Copying files. You can switch to the copy once it is ready.',
    'actions.use_files' => 'Use “:files”',
    'actions.use_files_question' => 'Use these files from now on? Agents will start in them. The current files are kept until you delete them.',
    'actions.files_used' => 'Now using these files.',
    'actions.back_up' => 'Back up',
    'actions.backing_up' => 'Backing up. Agents wait until it finishes.',
    'actions.restore' => 'Restore',
    'actions.restore_question' => 'Restore this backup? The current files are kept.',
    'actions.restoring' => 'Restoring backup…',
    'actions.delete_question' => 'Delete this project? Its folder on your machine stays.',
    'actions.deleted' => 'Project deleted.',
    'actions.label' => 'New project',
    'actions.link' => 'Link folder',
    'actions.link_submit' => 'Create link',
    'actions.check_files' => 'Check files',
    'actions.checking_files' => 'Checking the files.',
    'actions.make_place' => 'Create storage',
    'actions.making_place' => 'Creating storage…',
    'actions.confirm_folder' => 'Confirm',
    'actions.cancel_folder' => 'Cancel',
    'actions.folder_confirmed' => 'The folder is linked.',
    'actions.folder_cancelled' => 'The folder was not linked.',
    'actions.connect' => 'Connect folder',
    'actions.connect_submit' => 'Connect',
    'actions.folder_label' => 'Folder on the server',
    'actions.folder_placeholder' => '/srv/projects/atlas',
    'actions.cancel_access' => 'Cancel request',
    'actions.access_cancelled' => 'Request cancelled.',
    'actions.reconnect' => 'Reconnect',
    'actions.reconnect_submit' => 'Reconnect',
    'actions.keep_files' => 'Keep files',
    'actions.files_kept' => 'The files stay on your machine.',
    'actions.folder_connected' => 'The folder is connected. It is checked before agents use it.',
    'actions.folder_reconnected' => 'The folder is reconnected. It is checked before agents use it.',
    'actions.unlink' => 'Unlink :folder',
    'actions.unlink_question' => 'Unlink this folder? Your files stay where they are; agents stop using it.',
    'actions.unlinking' => 'The folder is being unlinked. Your files stay where they are.',

    // ----------[ Storage Delete Dialog ]----------

    'storage_delete_dialog.title' => 'Delete this copy?',
    'storage_delete_dialog.line' => 'Everything listed below will be lost. If anything changes before you confirm, nothing is deleted.',
    'storage_delete_dialog.delete' => 'Delete',
    'storage_delete_dialog.deleting' => 'Deleting once no agent is using it…',
    'storage_delete_dialog.nothing_lost' => 'Nothing is only in this copy.',
    'storage_delete_dialog.files' => 'Files',
    'storage_delete_dialog.staged' => 'Staged files',
    'storage_delete_dialog.changed' => 'Changed files',
    'storage_delete_dialog.new' => 'New files',
    'storage_delete_dialog.ignored' => 'Ignored files',
    'storage_delete_dialog.branch_commits' => 'Commits only here',
    'storage_delete_dialog.side' => 'Commits on other branches',
    'storage_delete_dialog.stash' => 'Stashed changes',
    'storage_delete_dialog.reflog' => 'Unreachable commits (reflog)',
    'storage_delete_dialog.commits' => ':count commit|:count commits',
    'storage_delete_dialog.backup' => 'Backup',
    'storage_delete_dialog.tested_backup' => 'A tested backup of it exists.',
    'storage_delete_dialog.no_tested_backup' => 'No tested backup of it exists.',

    // ----------[ Send Files Dialog ]----------

    'send_files_dialog.open' => 'Send my files',

    // ----------[ Get Files Dialog ]----------

    'get_files_dialog.open' => 'Get files',

    // ----------[ Transfer Dialog ]----------

    'transfer_dialog.change.added' => 'New',
    'transfer_dialog.change.changed' => 'Changed',
    'transfer_dialog.change.changed_on_both_sides' => 'Changed on both sides',
    'transfer_dialog.change.deleted' => 'Deleted',
    'transfer_dialog.choose' => 'Choose',
    'transfer_dialog.command.move' => 'journal tools :direction :id',
    'transfer_dialog.command.preview' => 'journal tools preview :direction',
    'transfer_dialog.leave_out' => 'Leave out',
    'transfer_dialog.line.completed' => 'Done. Run this in the project folder on your machine to look again.',
    'transfer_dialog.line.failed' => 'That did not work. Run this in the project folder on your machine to look again.',
    'transfer_dialog.line.incomplete' => 'These files changed on your machine since you looked, so they were left alone: :paths. Run this in the project folder on your machine to look again.',
    'transfer_dialog.line.none' => 'Run this in the project folder on your machine to see what would change.',
    'transfer_dialog.line.previewed' => 'Choose the files, then run this in the project folder on your machine.',
    'transfer_dialog.line.previewing' => 'The journal is looking at the files.',
    'transfer_dialog.line.ready' => 'The files are ready. Your machine is getting them.',
    'transfer_dialog.line.sending' => 'The files are being moved.',
    'transfer_dialog.title.get' => 'Get the files from the journal',
    'transfer_dialog.title.send' => 'Send your files to the journal',

    // ----------[ Project Delete Dialog ]----------

    'project_delete_dialog.line' => 'This deletes the project. The agents below stop working in it and everything listed below is lost. Backups are kept. If anything changes before you confirm, nothing is deleted.',
    'project_delete_dialog.agents' => 'Agents in this project',
    'project_delete_dialog.no_agent' => 'No agents in this project.',
    'project_delete_dialog.volume' => 'Only in “:files”',
    'project_delete_dialog.backups' => '{0} No backup.|{1} 1 backup is kept.|[2,*] :count backups are kept.',

    // ----------[ Storage Status ]----------

    'storage_status.label.deleting' => 'Being deleted',
    'storage_status.label.not_checked' => 'Not checked yet',
    'storage_status.label.ready' => 'Ready',
    'storage_status.label.missing' => 'Folder missing',
    'storage_status.label.changed' => 'Different folder',
    'storage_status.label.waiting_for_access' => 'Waiting for server access',
    'storage_status.label.refused' => 'Folder unusable',
    'storage_status.label.unlinking' => 'Being unlinked',
    'storage_status.label.waiting_for_files' => 'Waiting for files',

    // ----------[ Reader ]----------

    'reader.last_backup' => 'Last backup :time',
    'reader.backup_tested' => 'Tested.',
    'reader.backup_not_tested' => 'Not tested yet.',
    'reader.backup_running' => 'Backing up',
    'reader.backup_writing' => 'Creating backup…',
    'reader.backup_testing' => 'Verifying backup…',
    'reader.backups' => 'Backups',
    'reader.files' => 'Files',
    'reader.no_files' => 'This project has no files yet. Use :create for a folder on the server, or :connect to link a folder of your machine.',
    'reader.in_use' => 'In use',
    'reader.space' => ':free of :total free',
    'reader.notice.reconnect' => 'Reconnect it, or choose another folder.',
    'reader.notice.storage' => ':storage: :status',
    'reader.reported_machine' => 'Machine',
    'reader.reported_folder' => 'Folder',
    'reader.reported_journal' => 'Journal',
    'reader.on_server' => 'On this server',
    'reader.on_machine' => 'On :machine',
    'reader.run_on_server' => 'Run this on the server',
    'reader.agents' => 'Agents',
    'reader.kept_on_machine' => 'The files stay on :machine. Agents work on them through a program in your terminal there.',
    'reader.server_needs_files' => 'Agents on the server cannot reach this folder. Connect a repository or upload the files.',

    // ----------[ Backup Disk ]----------

    'backup_disk.label.other' => 'Stored on another disk.',
    'backup_disk.label.same' => 'Stored on the same disk, so it will not survive a disk failure.',
    'backup_disk.label.unknown' => 'Disk unknown.',

    // ----------[ Mcp ]----------

    'mcp.tools.backups_restore.description' => 'Restore a backup of a project into a new volume beside its current files, for you to look at. The current files stay as they are, and the restore is made after the call.',
    'mcp.tools.backups_restore.backup.description' => 'The backup, by its id.',
    'mcp.tools.backups_create.description' => 'Back up everything in a project\'s own folder, encrypted, with its key kept elsewhere. The backup is written after the call; agents stop writing in the folder while it is made.',
    'mcp.tools.backups_create.project.description' => 'The project, by its number or id.',
    'mcp.tools.checkouts_create.description' => 'Gives you the project folder itself, or a separate copy of it on a branch of your own, to work in.',
    'mcp.tools.checkouts_create.mode.description' => 'project-folder to work in the folder itself, separate-copy for a full copy on a branch of your own that is never merged by itself.',
    'mcp.tools.checkouts_create.project.description' => 'The id of the project.',
    'mcp.tools.create.description' => 'Creates a project with the next project number.',
    'mcp.tools.create.folder.description' => 'The full path of its folder on the host.',
    'mcp.tools.create.name.description' => 'The project\'s name.',
    'mcp.tools.delete.description' => 'Deletes a project.',
    'mcp.tools.delete.project.description' => 'The id of the project.',
    'mcp.tools.update.description' => 'Changes a project; what is left out stays.',
    'mcp.tools.update.folder.description' => 'The full path of its folder on the host.',
    'mcp.tools.update.name.description' => 'The project\'s name.',
    'mcp.tools.update.project.description' => 'The id of the project.',

    // ----------[ Project Backup Report ]----------

    'project_backup_report.restore_damaged' => 'This backup is damaged and could not be opened. It was kept. Create a new backup.',
    'project_backup_report.restore_differs' => 'The restored backup does not match at :path. It was kept. Create a new backup.',

    // ----------[ Back Up Project Storage ]----------

    'back_up_project_storage.restore_key_missing' => 'The encryption key was unreadable, so the backup could not be tested. It was kept.',

    // ----------[ Storage Work Waiting ]----------

    'storage_work_waiting.for_writer' => 'Waiting for :name to finish working in this folder.',

    // ----------[ Card ]----------

    'card.from_project.badge' => 'Project',
    'card.from_project.label' => 'Project :number',

    // ----------[ Choices ]----------

    'choices.connect_label' => 'Connect a project',
    'choices.local_note' => 'Start it from its folder with the journal command.',

    // ----------[ Controllers ]----------

    'controllers.start_local_setup.new_project_name' => 'New project',

    // ----------[ Add Project Dialog ]----------

    'add_project_dialog.cancel_label' => 'Cancel',
    'add_project_dialog.line' => 'Where is your project?',
    'add_project_dialog.title' => 'Add project',

    // ----------[ Empty Notice ]----------

    'empty_notice.text' => 'A project is a folder your agents work in.',
    'empty_notice.title' => 'No projects yet',

    // ----------[ From Project ]----------

    'from_project.with_meta' => 'Project :number',

    // ----------[ Link Status ]----------

    'link_status.label.linked' => 'Linked',
    'link_status.label.waiting_for_its' => 'Waiting for its folder',
    'link_status.label.reported' => 'Waiting for your confirmation',

    // ----------[ Navigation ]----------

    'navigation.label' => 'Projects',

    // ----------[ Reader Link Line ]----------

    'reader_link_line' => 'Run in your folder',

    // ----------[ Reader Linked Folder ]----------

    'reader_linked_folder' => 'Linked folder',

    // ----------[ Reader Open Line ]----------

    'reader_open_line' => 'Open in that folder',

    // ----------[ Resource ]----------

    'resource.created_notice' => 'Project :number created.',
    'resource.link_line_notice' => 'Link for project :number is ready. Run it in your folder.',

    // ----------[ Setups ]----------

    'setups.folder_option.option.line' => 'Connect a project on your machine.',
    'setups.folder_option.option.title' => 'Connect your local project',

    // ----------[ Title ]----------

    'title' => 'Projects',

    // ----------[ Unknown Volume ]----------

    'unknown_volume.agent_label' => 'Files of :name',
    'unknown_volume.label' => ':project: :files',
    'unknown_volume.line' => ':fault · made on :made_on',

    // ----------[ Access ]----------

    'access.waiting_for_agents' => 'Waiting for running agents to finish',
    'access.checking' => 'Server access granted. Checking the folder…',

    // ----------[ Folder Check ]----------

    'folder_check.link' => 'This folder is a symbolic link to :target. Connect the target folder directly.',
    'folder_check.mount' => 'Another disk is mounted inside the folder at :folder. Connect a folder without one.',
    'folder_check.outside_git' => 'The Git data is stored outside this folder, at :folder. The agent can work in a separate copy instead.',
    'folder_check.name_clash' => ':first and :second differ only in letter case, and this disk may treat them as one file.',
    'folder_check.not_writable' => 'The agent user :user cannot write to :folder. Grant it write access. The journal never changes file ownership.',
    'folder_check.refused_by_docker' => 'Docker would not share :folder. On a Mac, allow it in Docker Desktop under Settings, Resources, File sharing.',
    'folder_check.missing' => 'The folder is not there.',
    'folder_check.slow' => 'The disk is slow, and the folder is still being checked. Try again.',
    'folder_check.replaced' => 'A different folder is now at this location. Confirm it before agents use it.',

    // ----------[ Operation ]----------

    'operation.waiting_for_server' => 'Waiting for the server to release the folder.',

    // ----------[ Storage Job ]----------

    'storage_job.trying_again' => 'Something went wrong on the server. Trying again in a minute.',

    // ----------[ Storage Operation Type ]----------

    'storage_operation_type.failed_label.backup' => 'Backup failed',
    'storage_operation_type.failed_label.copy' => 'Move failed',
    'storage_operation_type.failed_label.delete' => 'Delete failed',
    'storage_operation_type.failed_label.prepare' => 'Setup failed',
    'storage_operation_type.failed_label.restore' => 'Restore failed',
    'storage_operation_type.failed_label.transfer' => 'Transfer failed',
    'storage_operation_type.failed_label.unlink' => 'Unlink failed',

    // ----------[ Project Connection ]----------

    'project_connection.no_copy' => 'No copy yet',

    // ----------[ Storage ]----------

    'storage.label.current' => 'Project files',
    'storage.label.copy' => 'Separate copy',
    'storage.label.copy_on_branch' => 'Separate copy :branch',
    'storage.label.earlier' => 'Earlier files, from :time',
    'storage.label.moved' => 'Files copied :time',
    'storage.label.restored' => 'Files restored :time',
];
