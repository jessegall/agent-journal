<?php

declare(strict_types=1);

return [
    // ----------[ Agents Reader Addition ]----------

    'agents_reader_addition.not_writing' => 'Not writing',
    'agents_reader_addition.note' => ':folder :branch · :state',
    'agents_reader_addition.section' => 'Agents working here',
    'agents_reader_addition.unknown_agent' => 'An agent',
    'agents_reader_addition.writing' => 'Writing now',

    // ----------[ Frontend ]----------

    'frontend.checkout.checkout_changes_dialog.close' => 'Close',
    'frontend.checkout.checkout_changes_dialog.nothing_changed' => 'Nothing changed since the last commit.',
    'frontend.checkout.checkout_changes_dialog.reading' => 'Reading the changed files',
    'frontend.checkout.checkout_changes_dialog.title' => 'Changed files',
    'frontend.deletion.delete_dialog.reading' => 'Reading what would be lost',
    'frontend.deletion.delete_dialog.cancel' => 'Cancel',

    // ----------[ Checkout Changes Dialog ]----------

    'checkout_changes_dialog.review' => 'Review',

    // ----------[ Instructions Preview ]----------

    'instructions_preview.edit' => 'Edit',
    'instructions_preview.save' => 'Save',
    'instructions_preview.saved' => 'Saved in the agent\'s folder.',
    'instructions_preview.title' => 'Edit :path',

    // ----------[ Instructions ]----------

    'instructions.project_folder' => 'The folder the agent finds its project in',
    'instructions.project_name' => 'The name of the project the agent works in',

    // ----------[ Checkout Card ]----------

    'checkout_card.label' => 'Folder in :name',
    'checkout_card.mode.project_folder' => 'Project folder',
    'checkout_card.mode.separate_copy' => 'Separate copy',
    'checkout_card.status.ended' => 'Ended',
    'checkout_card.status.failed' => 'Could not be prepared',
    'checkout_card.status.preparing' => 'Preparing',
    'checkout_card.status.ready' => 'Ready',

    // ----------[ Checkout Menu ]----------

    'checkout_menu.switched' => 'The agent gets its new folder. Its card shows when it is ready.',
    'checkout_menu.use_project_folder' => 'Use the project folder',
    'checkout_menu.use_separate_copy' => 'Use a separate copy',

    // ----------[ Refused ]----------

    'refused.folder_preparing' => 'This agent\'s project folder is still being prepared. It starts once the folder is ready.',
    'refused.agent_working' => 'This agent is working now. Change its folder once its turn has ended.',
    'refused.link_code_refused' => 'That link code is not waiting, or it ran out: make a new link line on the project\'s page.',
    'refused.operation_ended' => 'This work on the files ended already.',
    'refused.disk_full' => ':missing more is needed on the disk with the agents’ volumes. Make room under Unused files.',
    'refused.loss_needs_user' => 'This project holds work that is saved nowhere else. A user must look at it and confirm the delete on the project page.',
    'refused.nothing_reported' => 'No folder waits for your confirmation.',
    'refused.not_outside_work' => 'This work is done by the journal itself, so it cannot be asked for from outside.',
    'refused.copy_differs' => 'The copy does not hold the same files as the folder, so the project keeps its folder. It is tried again later.',
    'refused.copy_failed' => 'The files could not all be copied, so the project keeps its folder. It is tried again later.',
    'refused.folder_busy' => 'Work goes on in this folder now, so it is moved later.',
    'refused.no_volume' => 'This project has no volume to fill yet.',
    'refused.source_unreachable' => 'This project has no folder the agents can reach yet. Connect one, or check its files, then try again.',
    'refused.changes_unread' => 'The changed files of this folder could not be read. Try again.',
    'refused.backup_key_missing' => 'The key of this backup could not be kept, so the backup was not made. Check that the credentials service runs, then try again.',
    'refused.backup_running' => 'A backup of this folder is being made, and nothing writes in it until it is done. Try again in a moment.',
    'refused.backup_damaged' => 'This backup is damaged and cannot be restored. Make a new backup.',
    'refused.restore_key_missing' => 'The key that opens this backup cannot be read, so it cannot be restored.',
    'refused.storage_not_deletable' => 'Only a separate copy or a volume whose files are ready can be deleted; a connected folder never is.',
    'refused.files_changed_since_looked' => 'The files changed since you looked at them, so nothing was deleted. Look again before you delete.',
    'refused.storage_not_switchable' => 'Only a ready volume your files were moved or restored into can become the current files.',
    'refused.backup_lfs' => ':path is a Git LFS file of which only the pointer is here, so a backup would not hold it. Fetch the file with git lfs pull, then try again.',
    'refused.backup_no_capacity' => ':missing more is needed on the disk with the backups. Make room there, then try again.',
    'refused.backup_submodule' => 'The submodule :path keeps its Git folder elsewhere, so a backup would not hold it. Absorb it with git submodule absorbgitdirs, then try again.',
    'refused.backup_unsaved' => 'A file of this project could not be saved, so the backup was not made. Try again.',
    'refused.no_checkout' => 'This agent does not work in this project.',
    'refused.folder_changed' => 'This agent\'s folder went missing or changed, so it does not start. Reconnect or restore the folder on the project\'s page.',
    'refused.folder_locked_by' => ':name writes in this folder now. Ask for a separate copy, or wait until it is done.',
    'refused.older_checkout_result' => 'This result is about an earlier preparation of the folder, so it was left out.',
    'refused.no_git' => 'This folder has no Git repository, so it cannot give a separate copy. Run git init and make a first commit in it, or work in the project folder.',
    'refused.empty_repository' => 'This repository has no commit yet, so it cannot give a separate copy. Make a first commit in it, or work in the project folder.',
    'refused.checkout_not_prepared' => 'Git could not prepare this folder. Try again in a moment.',
    'refused.folder_connected' => 'This project has this folder already.',
    'refused.access_given' => 'The server gave this folder already. Unlink it to take the access away.',
    'refused.not_reconnectable' => 'This folder is where it should be. Reconnect a folder that went missing or changed.',
    'refused.not_linked' => 'No folder on your computer is linked yet.',

    // ----------[ Running Storage Work ]----------

    'running_storage_work.line' => 'Storage work (:type) in project :number',

    // ----------[ Filters ]----------

    'filters.unused_files.label.all' => 'All',
    'filters.unused_files.label.lost' => 'Work that would be lost',
    'filters.unused_files.label.remakeable' => 'Can be made again',
    'filters.unused_files.label.unrecognised' => 'Not recognised',

    // ----------[ Volume Fault ]----------

    'volume_fault.label.not_current' => 'A copy that holds work; delete it on its project page after looking at it',
    'volume_fault.label.left_after_work' => 'Left after work and made again when needed; removed after the waiting days',
    'volume_fault.label.not_recorded' => 'No project uses it',
    'volume_fault.label.other_labels' => 'Not the volume its project was given',

    // ----------[ Settings ]----------

    'settings.label.remakeable_volume_days' => 'Days before volumes that can be made again are removed',

    // ----------[ Pages ]----------

    'pages.deleted_projects.title' => 'Backups of deleted projects',
    'pages.deleted_projects.item' => ':name (project :number)',
    'pages.deleted_projects.backups' => '{0} No backup|{1} 1 backup, made :time|[2,*] :count backups, the newest made :time',
    'pages.deleted_projects.restore' => 'Restore as a new project',
    'pages.deleted_projects.restore_question' => 'Restore its newest backup as a new project? Its files are restored into a volume of the new project, and folders are connected again.',
    'pages.deleted_projects.restoring' => 'Restoring the backup into a new project.',
    'pages.deleted_projects.empty_notice.title' => 'No backups of deleted projects',
    'pages.deleted_projects.empty_notice.text' => 'A project you delete keeps its backups here, found by the name or id it had.',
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
    'pages.setups.folder.select_label' => 'Select',
    'pages.setups.folder.title' => 'Choose a folder',
    'pages.setups.folder.try_again_label' => 'Try again',
    'pages.setups.local.bridge_note' => 'Turn on the system bridge in the installer to let the journal show your folders here.',
    'pages.setups.local.command_line' => 'Run this in your project\'s folder:',
    'pages.setups.local.continue_label' => 'Continue',
    'pages.setups.local.copied_label' => 'Copied',
    'pages.setups.local.copy_label' => 'Copy',
    'pages.setups.local.expires_label' => 'Expires at',
    'pages.setups.local.line' => 'Runs on your machine. Nothing is copied.',
    'pages.setups.local.show_label' => 'Show',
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
    'pages.unused_files.empty_notice.title' => 'Nothing needs your look',
    'pages.unused_files.empty_notice.text' => 'Storage in Docker that no project uses shows here after a check. Nothing is deleted.',

    // ----------[ Actions ]----------

    'actions.move' => 'Move into a volume',
    'actions.moving' => 'Copying the files into a new volume and comparing both. Choose them once they are ready.',
    'actions.use_files' => 'Use the files in :location',
    'actions.use_files_question' => 'Use these files from now on? Agents start in them next time, and the files used until now stay until you delete them.',
    'actions.files_used' => 'The project uses these files now.',
    'actions.back_up' => 'Back up',
    'actions.backing_up' => 'Backing up the files. Agents wait until it is done.',
    'actions.restore' => 'Restore',
    'actions.restore_question' => 'Restore this backup? It is restored beside the current files, which stay as they are.',
    'actions.restoring' => 'Restoring the backup beside the current files.',
    'actions.delete_question' => 'Delete this project? Its folder on your machine stays.',
    'actions.deleted' => 'Project deleted.',
    'actions.label' => 'New project',
    'actions.link' => 'Link a folder on your computer',
    'actions.link_submit' => 'Make the link line',
    'actions.check_files' => 'Check files',
    'actions.checking_files' => 'Checking the files.',
    'actions.make_place' => 'Make a place for its files',
    'actions.making_place' => 'Making a place for the files.',
    'actions.confirm_folder' => 'Confirm',
    'actions.cancel_folder' => 'Cancel',
    'actions.folder_confirmed' => 'The folder is linked.',
    'actions.folder_cancelled' => 'The folder was not linked.',
    'actions.connect' => 'Connect a folder',
    'actions.connect_submit' => 'Connect',
    'actions.folder_label' => 'Folder on the server',
    'actions.folder_placeholder' => '/srv/projects/atlas',
    'actions.cancel_access' => 'Cancel the folder request',
    'actions.access_cancelled' => 'The folder request is cancelled.',
    'actions.reconnect' => 'Reconnect',
    'actions.reconnect_submit' => 'Reconnect',
    'actions.keep_files' => 'Keep files on this computer',
    'actions.files_kept' => 'The files stay on your computer.',
    'actions.folder_connected' => 'The folder is connected. It is checked before agents use it.',
    'actions.folder_reconnected' => 'The folder is reconnected. It is checked before agents use it.',
    'actions.unlink' => 'Unlink :folder',
    'actions.unlink_question' => 'Unlink this folder? Your files stay where they are; agents stop using it.',
    'actions.unlinking' => 'The folder is being unlinked. Your files stay where they are.',

    // ----------[ Storage Delete Dialog ]----------

    'storage_delete_dialog.title' => 'Delete this copy?',
    'storage_delete_dialog.line' => 'Everything below is lost with it. Delete agrees to lose exactly this; if anything changes first, nothing is deleted.',
    'storage_delete_dialog.delete' => 'Delete',
    'storage_delete_dialog.deleting' => 'Deleting the copy once no agent writes in it.',
    'storage_delete_dialog.nothing_lost' => 'Nothing is only in this copy.',
    'storage_delete_dialog.files' => 'Files',
    'storage_delete_dialog.staged' => 'Staged files',
    'storage_delete_dialog.changed' => 'Changed files',
    'storage_delete_dialog.new' => 'New files',
    'storage_delete_dialog.ignored' => 'Ignored files',
    'storage_delete_dialog.side' => 'Commits on other branches',
    'storage_delete_dialog.stash' => 'Stash',
    'storage_delete_dialog.reflog' => 'Commits only the reflog still lists',
    'storage_delete_dialog.commits' => ':count commit|:count commits',
    'storage_delete_dialog.backup' => 'Backup',
    'storage_delete_dialog.tested_backup' => 'A tested backup of it exists.',
    'storage_delete_dialog.no_tested_backup' => 'No tested backup of it exists.',

    // ----------[ Project Delete Dialog ]----------

    'project_delete_dialog.line' => 'The project and its records go. The agents below stop working in it, everything below is lost, and its backups stay. If anything changes first, nothing is deleted.',
    'project_delete_dialog.agents' => 'Agents working in it',
    'project_delete_dialog.no_agent' => 'No agent works in it.',
    'project_delete_dialog.volume' => 'Only in :location',
    'project_delete_dialog.backups' => 'It has no backup.|Its backup stays.|Its :count backups stay.',

    // ----------[ Storage Status ]----------

    'storage_status.label.deleting' => 'Being deleted',
    'storage_status.label.not_checked' => 'Not checked yet',
    'storage_status.label.ready' => 'Ready',
    'storage_status.label.missing' => 'This folder is gone',
    'storage_status.label.changed' => 'This is not the folder you connected',
    'storage_status.label.waiting_for_access' => 'Waiting for access on the server',
    'storage_status.label.refused' => 'This folder cannot be used',
    'storage_status.label.unlinking' => 'Being unlinked',
    'storage_status.label.waiting_for_files' => 'Waiting for its files',

    // ----------[ Reader ]----------

    'reader.last_backup' => 'Last backup :time',
    'reader.backup_tested' => 'Tested.',
    'reader.backup_not_tested' => 'Not tested yet.',
    'reader.backup_running' => 'Backing up',
    'reader.backup_writing' => 'Writing the backup.',
    'reader.backup_testing' => 'Testing that the backup can be restored.',
    'reader.files' => 'Files',
    'reader.storage_note' => ':machine · :status · :space',
    'reader.space' => ':free free of :total',
    'reader.space_unknown' => 'free space unknown',
    'reader.reported_machine' => 'Computer',
    'reader.reported_folder' => 'Reported folder',
    'reader.reported_journal' => 'Journal',
    'reader.on_server' => 'On this server',
    'reader.on_machine' => 'On :machine',
    'reader.run_on_server' => 'Run this on the server',
    'reader.agents' => 'Agents',
    'reader.kept_on_machine' => 'The files stay on :machine. Agents work on them through a program in your terminal there.',
    'reader.server_needs_files' => 'An agent on the server cannot reach this folder. It needs a repository it can reach, or files you send.',

    // ----------[ Backup Disk ]----------

    'backup_disk.label.other' => 'It lies on another disk.',
    'backup_disk.label.same' => 'It lies on the same disk, so it does not help when that disk breaks.',
    'backup_disk.label.unknown' => 'Its disk is not known.',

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

    'project_backup_report.restore_damaged' => 'The backup could not be opened and unpacked: it is damaged. It is kept; make a new backup.',
    'project_backup_report.restore_differs' => 'The backup came back different at :path. It is kept; make a new backup.',

    // ----------[ Back Up Project Storage ]----------

    'back_up_project_storage.restore_key_missing' => 'The key that opens this backup could not be read, so it was not restored to test it. It is kept.',

    // ----------[ Storage Work Waiting ]----------

    'storage_work_waiting.for_writer' => 'Waits until :name is done writing in this folder.',

    // ----------[ Card ]----------

    'card.from_project.badge' => 'Project',
    'card.from_project.label' => 'Project :number',

    // ----------[ Controllers ]----------

    'controllers.start_local_setup.new_project_name' => 'New project',

    // ----------[ Creation Forms ]----------

    'creation_forms.label.folder' => 'Folder',
    'creation_forms.label.name' => 'Name',
    'creation_forms.placeholder' => 'Project name',
    'creation_forms.submit' => 'Create project',
    'creation_forms.title' => 'New project',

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

    // ----------[ Resource ]----------

    'resource.created_notice' => 'Project :number created.',
    'resource.link_line_notice' => 'Project :number\'s link line is ready: run it in your folder.',

    // ----------[ Setups ]----------

    'setups.folder_option.option.line' => 'Use a folder that is already here.',
    'setups.folder_option.option.title' => 'Folder on this machine',

    // ----------[ Title ]----------

    'title' => 'Projects',

    // ----------[ Unknown Volume ]----------

    'unknown_volume.line' => ':fault · made on :made_on',

    // ----------[ Access ]----------

    'access.waiting_for_agents' => 'Waiting until the running agents are done',
    'access.checking' => 'The server gave the folder; it is being checked',

    // ----------[ Folder Check ]----------

    'folder_check.link' => 'The folder is reached through a link that leads to :target. Connect that folder itself.',
    'folder_check.mount' => 'Another disk is mounted inside the folder at :folder. Connect a folder without one.',
    'folder_check.outside_git' => 'Its Git folder lies elsewhere, at :folder. The agent can work in a separate copy instead.',
    'folder_check.name_clash' => ':first and :second differ only in capitals, and this disk may keep them as one file.',
    'folder_check.not_writable' => 'The agents’ user :user may not write in :folder. Let it write there; the journal never changes who owns your files.',
    'folder_check.refused_by_docker' => 'Docker would not share :folder. On a Mac, allow it in Docker Desktop under Settings, Resources, File sharing.',
    'folder_check.missing' => 'The folder is not there.',
    'folder_check.slow' => 'The disk is slow, and the folder is still being checked. Try again.',
    'folder_check.replaced' => 'Another folder stands where this one was. Confirm it before agents use it.',

    // ----------[ Operation ]----------

    'operation.waiting_for_server' => 'Waiting until the server took the folder away.',
];
