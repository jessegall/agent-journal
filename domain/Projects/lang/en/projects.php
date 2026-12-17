<?php

declare(strict_types=1);

return [
    // ----------[ List ]----------

    'list.cloned_label' => 'Cloned from GitHub',

    // ----------[ Domain ]----------

    'domain.description' => 'Give agents a folder or a repository to work in, on this machine or in the journal.',
    'domain.title' => 'Projects',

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
    'frontend.transfer.transfer_dialog.reading' => 'Loading files…',
    'frontend.transfer.transfer_dialog.unsupported' => 'Cannot be moved',
    'frontend.docker.project_docker_dialog.title' => 'Docker',
    'frontend.docker.project_docker_dialog.reading' => 'Reading Docker',
    'frontend.docker.project_docker_dialog.close' => 'Close',

    // ----------[ Checkout Changes Dialog ]----------

    'checkout_changes_dialog.review' => 'Review',

    // ----------[ Instructions ]----------

    'instructions.project_folder' => 'The folder the agent finds its project in',
    'instructions.project_name' => 'The name of the project the agent works in',

    // ----------[ Checkout Card ]----------

    'checkout_card.label' => 'Folder in :name',
    'checkout_card.mode.project_folder' => 'Project folder',
    'checkout_card.mode.separate_copy' => 'Separate copy',
    'checkout_card.mode.worktree' => 'Worktree',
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
    'refused.agent_working' => 'This agent is working. Change its folder when it is done.',
    'refused.link_code_refused' => 'This link has expired or was already used. Create a new one on the project page.',
    'refused.operation_ended' => 'This task has already finished.',
    'refused.disk_full' => 'Not enough disk space. :missing more is needed. Free some space under Cleanup.',
    'refused.loss_needs_user' => 'This project has unsaved work that would be lost. Review and confirm the delete on the project page.',
    'refused.copy_differs' => 'The copy does not match the folder, so the project keeps using the folder. It will try again later.',
    'refused.copy_failed' => 'Copying failed, so the project keeps using the folder. It will try again later.',
    'refused.folder_busy' => 'An agent is working in this folder. It will be moved later.',
    'refused.source_unreachable' => 'Agents cannot reach this project\'s folder yet. Connect a folder or check its files, then try again.',
    'refused.changes_unread' => 'Could not read the changes in this folder. Try again.',
    'refused.backup_key_missing' => 'Could not save the backup\'s encryption key. Check that the credentials service is running and try again.',
    'refused.backup_running' => 'A backup of this folder is running. Try again when it finishes.',
    'refused.backup_damaged' => 'This backup is damaged and cannot be restored. Make a new backup.',
    'refused.restore_key_missing' => 'This backup cannot be restored because its encryption key is unreadable.',
    'refused.storage_not_deletable' => 'Only a separate copy that is ready can be deleted. A connected folder cannot.',
    'refused.files_changed_since_looked' => 'The files changed, so nothing was deleted. Review them and try again.',
    'refused.storage_not_switchable' => 'Only a ready copy can be used as the project\'s files.',
    'refused.backup_lfs' => ':path is a Git LFS file that has not been downloaded, so it cannot be backed up. Run git lfs pull and try again.',
    'refused.backup_no_capacity' => 'Not enough disk space for the backup. :missing more is needed.',
    'refused.backup_submodule' => 'The submodule :path stores its Git data outside the project, so it cannot be backed up. Run git submodule absorbgitdirs and try again.',
    'refused.backup_folder_unwritable' => 'The journal cannot write to its backups folder. Run the update again, or give the agents\' Docker user access to it.',
    'refused.backup_unsaved' => 'A file could not be saved, so no backup was made. Try again.',
    'refused.transfer_files_differ' => ':path did not arrive complete, so nothing changed. Send the files again.',
    'refused.transfer_history_refused' => 'The Git history holds a private file of your program or the journal\'s folder, so it was not sent. Send the files without the history.',
    'refused.transfer_list_changed' => 'Your files changed. Check them again before you send.',
    'refused.transfer_nothing_chosen' => 'Choose at least one file, or close this window.',
    'refused.transfer_not_ready' => 'The files cannot be sent right now. Check your files again.',
    'refused.transfer_remote_unreachable' => 'Could not get the project from its repository. Make the repository public over HTTPS, or send all files.',
    'refused.transfer_path_unknown' => ':path is not in the list. Choose a file from the list.',
    'refused.transfer_server_changed' => 'The files in the journal changed. Check them again before you send.',
    'refused.folder_changed' => 'This agent\'s folder is missing or has changed, so it cannot start. Reconnect or restore it on the project page.',
    'refused.folder_locked_by' => ':name is working in this folder. Use a separate copy, or wait until it is done.',
    'refused.no_git' => 'This folder is not a Git repository, so it cannot be copied separately. Run git init and make a first commit, or use the project folder.',
    'refused.empty_repository' => 'This repository has no commits yet, so it cannot be copied separately. Make a first commit, or use the project folder.',
    'refused.checkout_not_prepared' => 'Git could not prepare this folder. Try again in a moment.',
    'refused.folder_connected' => 'This folder is already connected to the project.',
    'refused.host_folders_unavailable' => 'Folders on this server cannot be used here. Clone, import or transfer the project instead.',
    'refused.folder_linked' => 'This folder is linked on your machine, so agents reach it only through a driver in a terminal there.',
    'refused.access_given' => 'This folder is already shared with the server. Unlink it to remove access.',
    'refused.not_reconnectable' => 'This folder is fine and needs no reconnecting.',
    'refused.not_linked' => 'No folder on your machine is linked yet.',
    'refused.worktree_not_removed' => 'This worktree has changed since it was checked. Look at it again before you delete it.',
    'refused.repository_not_started' => 'The Git repository of the new project could not be made. Try again.',

    // ----------[ Running Storage Work ]----------

    'running_storage_work.line' => ':type running in project :number',

    // ----------[ Filters ]----------

    'filters.unused_files.label.all' => 'All',
    'filters.unused_files.label.lost' => 'Unsaved work',
    'filters.unused_files.label.remakeable' => 'Can be recreated',
    'filters.unused_files.label.unrecognised' => 'Unknown',
    'filters.list.label.all' => 'All',
    'filters.list.label.ready' => 'Ready',

    // ----------[ Volume Fault ]----------

    'volume_fault.label.agent_deleted' => 'This agent is deleted. Review its files before deleting.',
    'volume_fault.label.not_current' => 'Contains unsaved work. Review it on the project page before deleting.',
    'volume_fault.label.left_after_work' => 'Left over from finished work. Deleted automatically later.',
    'volume_fault.label.not_recorded' => 'No project uses it',
    'volume_fault.label.other_labels' => 'Does not match its project',

    // ----------[ Settings ]----------

    'settings.description.remakeable_volume_days' => 'Copies that can be recreated are deleted after this many days. Files with unsaved work are never deleted automatically.',
    'settings.label.remakeable_volume_days' => 'Keep copies for',
    'settings.unit.days' => 'days',

    // ----------[ Pages ]----------

    'pages.add_project.another_label' => 'Add another project',
    'pages.add_project.done_label' => 'Done',
    'pages.deleted_projects.title' => 'Backups',
    'pages.deleted_projects.item' => ':name (project :number)',
    'pages.deleted_projects.backups' => '{0} No backups|{1} 1 backup, :time|[2,*] :count backups, latest :time',
    'pages.deleted_projects.restore' => 'Restore',
    'pages.deleted_projects.restore_question' => 'Restore the latest backup as a new project? Connect its folders again afterwards.',
    'pages.deleted_projects.restoring' => 'Restoring backup…',
    'pages.deleted_projects.empty_notice.title' => 'No backups',
    'pages.deleted_projects.empty_notice.text' => 'Backups of deleted projects show here.',
    'pages.unused_files.leftovers' => 'Still cleaning up: :projects.',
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
    'pages.setups.local.step_lines.agents_run_in' => 'Agents run in your project\'s folder.',
    'pages.setups.local.step_lines.they_use_your' => 'They use the login of the program on your machine.',
    'pages.setups.local.step_lines.your_machine_must' => 'Your machine must be on while they work.',
    'pages.setups.local.title' => 'Local project',
    'pages.setups.local.waiting_label' => 'Waiting for you to run the command',
    'pages.setups.ready.line' => 'You can add more projects anytime from Projects.',
    'pages.setups.ready.primary.label' => 'Finish setup',
    'pages.setups.ready.title' => 'You\'re ready',
    'pages.unused_files.title' => 'Cleanup',
    'pages.unused_files.check' => 'Check now',
    'pages.unused_files.way_line' => 'Look for project files that nothing uses any more.',
    'pages.unused_files.checking' => 'Checking storage…',
    'pages.unused_files.delete_all' => 'Delete unused files',
    'pages.unused_files.delete_all_question' => 'Delete all unused files? What is in them is lost; the files of deleted agents stay.',
    'pages.unused_files.deleted' => 'Unused files deleted.',
    'pages.unused_files.empty_notice.title' => 'Nothing to review',
    'pages.unused_files.empty_notice.text' => 'Files no project uses show here. Only files that can be recreated are deleted automatically.',
    'pages.setups.new.create_label' => 'Create project',
    'pages.setups.new.creating_label' => 'Creating',
    'pages.setups.new.line' => 'The journal keeps its files in a new Git repository. You can publish it to GitHub later.',
    'pages.setups.new.name_hint' => 'You can change it later.',
    'pages.setups.new.name_label' => 'Name',
    'pages.setups.new.title' => 'Start a new project',

    // ----------[ Actions ]----------

    'actions.move' => 'Move to server',
    'actions.moving' => 'Copying files. You can switch to the copy once it is ready.',
    'actions.use_files' => 'Use “:files”',
    'actions.use_files_question' => 'Use these files from now on? Agents will start in them. The current files are kept until you delete them.',
    'actions.files_used' => 'Now using these files.',
    'actions.turn_off_docker' => 'Turn off Docker',
    'actions.docker_turned_off' => 'Docker is off for this project. Its images and data are kept.',
    'actions.turn_on_docker' => 'Turn on Docker',
    'actions.docker_turned_on' => 'Docker is on for this project from the next turn of its agents.',
    'actions.back_up' => 'Back up',
    'actions.backing_up' => 'Backing up. Agents wait until it finishes.',
    'actions.restore' => 'Restore',
    'actions.restore_question' => 'Restore this backup? The current files are kept.',
    'actions.restoring' => 'Restoring backup…',
    'actions.delete_question' => 'Delete this project? Its folder on your machine stays.',
    'actions.deleted' => 'Project deleted.',
    'actions.label' => 'New project',
    'actions.start_chat' => 'Start chat',
    'actions.link' => 'Link folder',
    'actions.link_submit' => 'Create link',
    'actions.check_files' => 'Check files',
    'actions.checking_files' => 'Checking files…',
    'actions.make_place' => 'Create folder',
    'actions.making_place' => 'Creating folder…',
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
    'actions.folder_connected' => 'Folder connected. It is checked before agents use it.',
    'actions.folder_reconnected' => 'Folder reconnected. It is checked before agents use it.',
    'actions.unlink' => 'Unlink :folder',
    'actions.unlink_question' => 'Unlink this folder? Your files stay where they are; agents stop using it.',
    'actions.unlinking' => 'Unlinking the folder. Your files stay where they are.',

    // ----------[ Storage Delete Dialog ]----------

    'storage_delete_dialog.title' => 'Delete this copy?',
    'storage_delete_dialog.line' => 'Everything listed below will be deleted.',
    'storage_delete_dialog.delete' => 'Delete',
    'storage_delete_dialog.deleting' => 'Deleting when no agent is using it…',
    'storage_delete_dialog.nothing_lost' => 'Nothing would be lost.',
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
    'storage_delete_dialog.tested_backup' => 'Has a tested backup.',
    'storage_delete_dialog.no_tested_backup' => 'No tested backup.',

    // ----------[ Send Files Dialog ]----------

    'send_files_dialog.open' => 'Send files',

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
    'transfer_dialog.line.completed' => 'Done. Run this in the project folder on your machine to check again.',
    'transfer_dialog.line.failed' => 'Something went wrong. Run this in the project folder on your machine to check again.',
    'transfer_dialog.line.incomplete' => 'These files changed on your machine, so they were skipped: :paths. Run this in the project folder on your machine to check again.',
    'transfer_dialog.line.none' => 'Run this in the project folder on your machine to see what would change.',
    'transfer_dialog.line.previewed' => 'Choose the files, then run this in the project folder on your machine.',
    'transfer_dialog.line.previewing' => 'Checking the files…',
    'transfer_dialog.line.ready' => 'Downloading the files to your machine…',
    'transfer_dialog.line.sending' => 'Sending the files…',
    'transfer_dialog.title.get' => 'Get files',
    'transfer_dialog.title.send' => 'Send files',

    // ----------[ Project Delete Dialog ]----------

    'project_delete_dialog.line' => 'The agents below stop working in it, and everything listed below is deleted. Backups are kept.',
    'project_delete_dialog.agents' => 'Agents in this project',
    'project_delete_dialog.no_agent' => 'No agents in this project.',
    'project_delete_dialog.volume' => 'Only in “:files”',
    'project_delete_dialog.backups' => '{0} No backup.|{1} 1 backup is kept.|[2,*] :count backups are kept.',

    // ----------[ Storage Status ]----------

    'storage_status.label.deleting' => 'Deleting',
    'storage_status.label.not_checked' => 'Not checked yet',
    'storage_status.label.ready' => 'Ready',
    'storage_status.label.missing' => 'Folder missing',
    'storage_status.label.changed' => 'Different folder',
    'storage_status.label.waiting_for_access' => 'Waiting for server access',
    'storage_status.label.refused' => 'Folder unusable',
    'storage_status.label.unlinking' => 'Unlinking',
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
    'reader.on_server' => 'On this server',
    'reader.on_machine' => 'On :machine',
    'reader.run_on_server' => 'Run this on the server',
    'reader.agents' => 'Agents',
    'reader.kept_on_machine' => 'The files stay on :machine. Agents work on them through a driver in your terminal there.',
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
    'mcp.tools.checkouts_create.project.description' => 'The number of the project.',
    'mcp.tools.create.description' => 'Creates a project with the next project number.',
    'mcp.tools.create.folder.description' => 'The full path of its folder on the host.',
    'mcp.tools.create.name.description' => 'The project\'s name.',
    'mcp.tools.delete.description' => 'Deletes a project.',
    'mcp.tools.delete.project.description' => 'The number of the project.',
    'mcp.tools.update.description' => 'Changes a project; what is left out stays.',
    'mcp.tools.update.folder.description' => 'The full path of its folder on the host.',
    'mcp.tools.update.name.description' => 'The project\'s name.',
    'mcp.tools.update.project.description' => 'The number of the project.',
    'mcp.tools.index.description' => 'Lists the projects a page at a time, newest first, with their number and name.',
    'mcp.tools.dispatch.description' => 'Starts a subagent of yours on a profile with one job. It gets its own number and an inbox with you, whose first message is the work. A subagent that only reads works in your project folder, one that changes files in a copy on a branch of its own. A repeated call with the same work or key gives back the first receipt.',
    'mcp.tools.dispatch.key' => 'A key of up to 120 characters that names this job, so calling again with it gives back the first receipt. Use a new key for new work.',
    'mcp.tools.dispatch.mode' => 'direct to read your folder, worktree for a copy of the project on a branch of its own. Leave it out to choose by the profile: a subagent that changes files gets its own copy.',
    'mcp.tools.dispatch.name' => 'The subagent\'s name, up to 120 characters.',
    'mcp.tools.dispatch.profile' => 'The number of the profile the subagent works by, from profiles_index.',
    'mcp.tools.dispatch.work' => 'The job, up to 20000 characters. It becomes the first message of your inbox with the subagent.',

    // ----------[ Project Backup Report ]----------

    'project_backup_report.restore_damaged' => 'This backup is damaged and could not be opened. It was kept. Create a new backup.',
    'project_backup_report.restore_differs' => 'The backup test failed at :path. The backup was kept. Create a new one.',

    // ----------[ Back Up Project Storage ]----------

    'back_up_project_storage.restore_key_missing' => 'The encryption key was unreadable, so the backup could not be tested. It was kept.',

    // ----------[ Storage Work Waiting ]----------

    'storage_work_waiting.for_writer' => 'Waiting for :name to finish working in this folder.',

    // ----------[ Card ]----------

    'card.from_project.badge' => 'Project',
    'card.from_project.label' => 'Project :number',

    // ----------[ Choices ]----------

    'choices.busy_line' => ':source · Another agent is working here',
    'choices.local_start.cancel_label' => 'Cancel',
    'choices.local_start.connecting_title' => 'Connecting a local project',
    'choices.local_start.start_label' => 'Start',
    'choices.local_start_command_line' => 'Run this in your project\'s folder. It links the folder and starts the chat there.',
    'choices.local_start_label' => 'Start chat for local project',
    'choices.local_start_line' => 'Run one command in your project\'s folder',
    'choices.source.git' => 'Git · :repository',
    'choices.source.journal' => 'In the journal',
    'choices.source.machine' => 'On your machine · :folder',
    'choices.source.server' => 'On this server · :folder',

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
    'setups.new_option.new_chat_label' => 'New project',
    'setups.new_option.option.line' => 'An empty project with its own Git repository.',
    'setups.new_option.option.title' => 'New project',

    // ----------[ Title ]----------

    'title' => 'Projects',

    // ----------[ Unknown Volume ]----------

    'unknown_volume.agent_label' => 'Files of :name',
    'unknown_volume.label' => ':project: :files',
    'unknown_volume.line' => ':fault · created :made_on',

    // ----------[ Access ]----------

    'access.waiting_for_agents' => 'Waiting for running agents to finish',
    'access.checking' => 'Server access granted. Checking the folder…',

    // ----------[ Folder Check ]----------

    'folder_check.link' => 'This folder is a symbolic link to :target. Connect the target folder directly.',
    'folder_check.mount' => 'Another disk is mounted inside the folder at :folder. Connect a folder without one.',
    'folder_check.outside_git' => 'The Git data is stored outside this folder, at :folder. The agent can work in a separate copy instead.',
    'folder_check.name_clash' => ':first and :second differ only in letter case, and this disk may treat them as one file.',
    'folder_check.not_writable' => ':user cannot write to :folder. Give it write access.',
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
    'storage.label.worktree' => 'Worktree',

    // ----------[ Mark ]----------

    'mark.request' => 'Project request',

    // ----------[ Addressed Record ]----------

    'addressed_record.open_label' => 'Open project',

    // ----------[ Docker ]----------

    'docker.title' => 'Docker',
    'docker.note' => 'Agents in the main folder share databases. Separate copies start empty.',
    'docker.disk' => 'Disk',
    'docker.disk_space' => ':free free of :total',
    'docker.state' => 'Docker',
    'docker.running' => 'Running',
    'docker.stopped' => 'Stopped',
    'docker.refused' => 'Not started: the folder holds a journal key, such as in a .journal.bak folder. Delete it and start the agent again.',
    'docker.last_used' => 'Last used',
    'docker.not_used' => 'Docker hasn’t run in this project yet. It starts when an agent uses it.',
    'docker.off' => 'Docker is off. Turn it on in this project.',
    'docker.deleted_too' => 'Its Docker images, containers and databases are deleted too. They cannot be restored.',

    // ----------[ Dispatch ]----------

    'dispatch.account' => 'There is no account for this profile\'s driver. Connect one under Accounts, then dispatch again.',
    'dispatch.arguments' => 'agents_dispatch takes only profile, name, work, workspaceMode and requestKey. Leave out the others: the subagent works for you, in your folder.',
    'dispatch.assignment_gone' => 'The subagent of this request was deleted. To start the work again, call agents_dispatch with a new requestKey.',
    'dispatch.live_run' => 'Only an agent in a running turn can start a subagent. Dispatch from your turn.',
    'dispatch.no_checkout' => 'A subagent works in your project folder, and this turn has none. Choose a project with project_checkouts_create, then dispatch in your next turn.',
    'dispatch.writer_needs_tree' => 'A subagent that changes files cannot work in your folder. Leave out workspaceMode, or choose worktree.',
];
