<?php

declare(strict_types=1);

return [
    // ----------[ Access ]----------

    'access.checking' => 'Server access granted. Checking the folder…',
    'access.waiting_for_agents' => 'Waiting for running agents to finish',

    // ----------[ Actions ]----------

    'actions.access_cancelled' => 'Request cancelled.',
    'actions.back_up' => 'Back up',
    'actions.backing_up' => 'Backing up. Agents wait until it finishes.',
    'actions.cancel_access' => 'Cancel request',
    'actions.check_files' => 'Check files',
    'actions.checking_files' => 'Checking files…',
    'actions.connect' => 'Connect folder',
    'actions.connect_submit' => 'Connect',
    'actions.delete_question' => 'Delete this project? Its folder on your machine stays.',
    'actions.deleted' => 'Project deleted.',
    'actions.docker_turned_off' => 'Docker is off for this project. Its images and data are kept.',
    'actions.docker_turned_on' => 'Docker is on for this project from the next turn of its agents.',
    'actions.files_kept' => 'The files stay on your machine.',
    'actions.files_used' => 'Now using these files.',
    'actions.folder_connected' => 'Folder connected. It is checked before agents use it.',
    'actions.folder_label' => 'Folder on the server',
    'actions.folder_placeholder' => '/srv/projects/atlas',
    'actions.folder_reconnected' => 'Folder reconnected. It is checked before agents use it.',
    'actions.keep_files' => 'Keep files',
    'actions.label' => 'New project',
    'actions.link' => 'Link folder',
    'actions.link_submit' => 'Create link',
    'actions.make_place' => 'Create folder',
    'actions.making_place' => 'Creating folder…',
    'actions.move' => 'Move to server',
    'actions.moving' => 'Copying files. You can switch to the copy once it is ready.',
    'actions.reconnect' => 'Reconnect',
    'actions.reconnect_submit' => 'Reconnect',
    'actions.restore' => 'Restore',
    'actions.restore_question' => 'Restore this backup? The current files are kept.',
    'actions.restoring' => 'Restoring backup…',
    'actions.start_chat' => 'Start chat',
    'actions.turn_off_docker' => 'Turn off Docker',
    'actions.turn_on_docker' => 'Turn on Docker',
    'actions.unlink' => 'Unlink :folder',
    'actions.unlink_question' => 'Unlink this folder? Your files stay where they are; agents stop using it.',
    'actions.unlinking' => 'Unlinking the folder. Your files stay where they are.',
    'actions.use_files' => 'Use “:files”',
    'actions.use_files_question' => 'Use these files from now on? Agents will start in them. The current files are kept until you delete them.',

    // ----------[ Add Project Dialog ]----------

    'add_project_dialog.cancel_label' => 'Cancel',
    'add_project_dialog.line' => 'Where is your project?',
    'add_project_dialog.title' => 'Add project',

    // ----------[ Addressed Record ]----------

    'addressed_record.open_label' => 'Open project',

    // ----------[ Agent Projects ]----------

    'agent_projects.add' => 'Add',
    'agent_projects.add_copy' => 'Add a copy',
    'agent_projects.added' => 'Project added. The agent works there from its next message.',
    'agent_projects.beside' => 'Added · :folder',
    'agent_projects.close_label' => 'Close',
    'agent_projects.line' => 'The agent can read and write in every project it has.',
    'agent_projects.remove' => 'Remove',
    'agent_projects.title' => 'Projects of :agent',
    'agent_projects.works_here' => 'Works here · :folder',

    // ----------[ Agent Setting ]----------

    'agent_setting.change' => 'Add or remove…',
    'agent_setting.none' => 'No project',
    'agent_setting.title' => 'Project',

    // ----------[ Agents Reader Extension ]----------

    'agents_reader_extension.line' => ':place · :state',
    'agents_reader_extension.not_writing' => 'Not editing',
    'agents_reader_extension.section' => 'Agents working here',
    'agents_reader_extension.unknown_agent' => 'An agent',
    'agents_reader_extension.writing' => 'Editing files',

    // ----------[ Back Up Project Storage ]----------

    'back_up_project_storage.restore_key_missing' => 'The encryption key was unreadable, so the backup could not be tested. It was kept.',

    // ----------[ Backup Disk ]----------

    'backup_disk.label.other' => 'Stored on another disk.',
    'backup_disk.label.same' => 'Stored on the same disk, so it will not survive a disk failure.',
    'backup_disk.label.unknown' => 'Disk unknown.',

    // ----------[ Card ]----------

    'card.from_project.badge' => 'Project',
    'card.from_project.label' => 'Project :number',

    // ----------[ Checkout Card ]----------

    'checkout_card.label' => 'Folder in :name',
    'checkout_card.status.ended' => 'Ended',
    'checkout_card.status.failed' => 'Failed',
    'checkout_card.status.preparing' => 'Preparing',
    'checkout_card.status.ready' => 'Ready',

    // ----------[ Checkout Changes Dialog ]----------

    'checkout_changes_dialog.review' => 'Review',

    // ----------[ Checkout Menu ]----------

    'checkout_menu.switched' => 'Folder changed. The agent will use it once it is ready.',
    'checkout_menu.use_project_folder' => 'Use project folder',
    'checkout_menu.use_separate_copy' => 'Use separate copy',

    // ----------[ Choices ]----------

    'choices.busy_line' => ':source · Another agent is working here',
    'choices.copy.line' => 'Work in a copy on its own branch',
    'choices.copy.unavailable' => 'Only for a project with Git',
    'choices.folder.busy' => 'Another agent is working here',
    'choices.folder.line' => 'Work directly in the project\'s files',
    'choices.local_start.cancel_label' => 'Cancel',
    'choices.local_start.connecting_title' => 'Connecting a local project',
    'choices.local_start.start_label' => 'Start',
    'choices.local_start_command_line' => 'Run this in your project\'s folder. It links the folder and starts the chat there.',
    'choices.local_start_label' => 'Start chat for local project',
    'choices.local_start_line' => 'Run one command in your project\'s folder',
    'choices.preparing_line' => 'Preparing the files',
    'choices.source.git' => 'Git · :repository',
    'choices.source.journal' => 'In the journal',
    'choices.source.machine' => 'On your machine · :folder',
    'choices.source.server' => 'On this server · :folder',
    'choices.unready_line' => 'The files are not ready. Open the project to see why.',

    // ----------[ Controllers ]----------

    'controllers.start_local_setup.new_project_name' => 'New project',

    // ----------[ Docker ]----------

    'docker.deleted_too' => 'Its Docker images, containers and databases are deleted too. They cannot be restored.',
    'docker.disk' => 'Disk',
    'docker.disk_space' => ':free free of :total',
    'docker.last_used' => 'Last used',
    'docker.not_used' => 'Docker hasn’t run in this project yet. It starts when an agent uses it.',
    'docker.note' => 'Agents in the main folder share databases. Separate copies start empty.',
    'docker.off' => 'Docker is off. Turn it on in this project.',
    'docker.refused' => 'Not started: the folder holds a journal key, such as in a .journal.bak folder. Delete it and start the agent again.',
    'docker.running' => 'Running',
    'docker.state' => 'Docker',
    'docker.stopped' => 'Stopped',
    'docker.title' => 'Docker',

    // ----------[ Domain ]----------

    'domain.description' => 'Give agents a folder or a repository to work in, on this machine or in the journal.',
    'domain.title' => 'Projects',

    // ----------[ Empty Notice ]----------

    'empty_notice.text' => 'A project is a folder your agents work in.',
    'empty_notice.title' => 'No projects yet',

    // ----------[ Filters ]----------

    'filters.list.label.all' => 'All',
    'filters.list.label.ready' => 'Ready',
    'filters.unused_files.label.all' => 'All',
    'filters.unused_files.label.lost' => 'Unsaved work',
    'filters.unused_files.label.remakeable' => 'Can be recreated',
    'filters.unused_files.label.unrecognised' => 'Unknown',

    // ----------[ Folder Check ]----------

    'folder_check.link' => 'This folder is a symbolic link to :target. Connect the target folder directly.',
    'folder_check.missing' => 'The folder is not there.',
    'folder_check.mount' => 'Another disk is mounted inside the folder at :folder. Connect a folder without one.',
    'folder_check.name_clash' => ':first and :second differ only in letter case, and this disk may treat them as one file.',
    'folder_check.not_writable' => ':user cannot write to :folder. Give it write access.',
    'folder_check.outside_git' => 'The Git data is stored outside this folder, at :folder. The agent can work in a separate copy instead.',
    'folder_check.refused_by_docker' => 'Docker would not share :folder. On a Mac, allow it in Docker Desktop under Settings, Resources, File sharing.',
    'folder_check.replaced' => 'A different folder is now at this location. Confirm it before agents use it.',
    'folder_check.slow' => 'The disk is slow, and the folder is still being checked. Try again.',

    // ----------[ Folder Matches ]----------

    'folder_matches.count_line_of.1_folder_below' => '1 folder below :home',
    'folder_matches.count_line_of.folders_below' => ':count folders below :home',
    'folder_matches.no_match_text' => 'No folder below :home matches ":words".',

    // ----------[ Folder Mode ]----------

    'folder_mode.project_folder' => 'Project folder',
    'folder_mode.separate_copy' => 'Separate copy',
    'folder_mode.worktree' => 'Worktree',

    // ----------[ From Project ]----------

    'from_project.with_meta' => 'Project :number',

    // ----------[ Frontend ]----------

    'frontend.checkout.checkout_changes_dialog.close' => 'Close',
    'frontend.checkout.checkout_changes_dialog.nothing_changed' => 'Nothing changed since the last commit.',
    'frontend.checkout.checkout_changes_dialog.reading' => 'Loading changed files…',
    'frontend.checkout.checkout_changes_dialog.title' => 'Changed files',
    'frontend.docker.project_docker_dialog.close' => 'Close',
    'frontend.docker.project_docker_dialog.reading' => 'Reading Docker',
    'frontend.docker.project_docker_dialog.title' => 'Docker',
    'frontend.form.folder_field.cancel' => 'Cancel',
    'frontend.form.folder_field.choose_a_folder' => 'Choose a folder',
    'frontend.form.folder_field.no_folder_chosen' => 'No folder chosen',
    'frontend.form.folder_field.no_folders_here' => 'No folders here',
    'frontend.form.folder_field.reading_folders' => 'Loading folders',
    'frontend.form.folder_field.search_folders' => 'Search folders',
    'frontend.form.folder_field.select' => 'Select',
    'frontend.transfer.transfer_dialog.close' => 'Close',
    'frontend.transfer.transfer_dialog.copied' => 'Copied',
    'frontend.transfer.transfer_dialog.copy' => 'Copy',
    'frontend.transfer.transfer_dialog.reading' => 'Loading files…',
    'frontend.transfer.transfer_dialog.unsupported' => 'Cannot be moved',

    // ----------[ Get Files Dialog ]----------

    'get_files_dialog.open' => 'Get files',

    // ----------[ Import Refused ]----------

    'import_refused.because' => 'The instructions import :chain, which cannot be read: :reason Fix that line to start the agent.',
    'import_refused.cycle' => 'it imports itself.',
    'import_refused.missing' => 'that file does not exist.',
    'import_refused.outside' => 'it lies outside the project folder.',
    'import_refused.private' => 'it is a private file.',

    // ----------[ Instructions ]----------

    'instructions.project_folder' => 'The folder the agent finds its project in',
    'instructions.project_name' => 'The name of the project the agent works in',

    // ----------[ Link Status ]----------

    'link_status.label.linked' => 'Linked',
    'link_status.label.waiting_for_its' => 'Waiting for its folder',

    // ----------[ List ]----------

    'list.cloned_label' => 'Cloned from GitHub',

    // ----------[ Mcp ]----------

    'mcp.tools.backups_create.description' => 'Back up everything in a project\'s own folder, encrypted, with its key kept elsewhere. The backup is written after the call; agents stop writing in the folder while it is made.',
    'mcp.tools.backups_create.project.description' => 'The project, by its number or id.',
    'mcp.tools.backups_restore.backup.description' => 'The backup, by its id.',
    'mcp.tools.backups_restore.description' => 'Restore a backup of a project into a new volume beside its current files, for you to look at. The current files stay as they are, and the restore is made after the call.',
    'mcp.tools.checkouts_create.description' => 'Gives you the project folder itself, or a separate copy of it on a branch of your own, to work in.',
    'mcp.tools.checkouts_create.mode.description' => 'project-folder to work in the folder itself, separate-copy for a full copy on a branch of your own that is never merged by itself.',
    'mcp.tools.checkouts_create.project.description' => 'The number of the project.',
    'mcp.tools.create.description' => 'Creates a project with the next project number.',
    'mcp.tools.create.folder.description' => 'The full path of its folder on the host.',
    'mcp.tools.create.name.description' => 'The project\'s name.',
    'mcp.tools.delete.description' => 'Deletes a project.',
    'mcp.tools.delete.project.description' => 'The number of the project.',
    'mcp.tools.index.description' => 'Lists the projects a page at a time, newest first, with their number and name.',
    'mcp.tools.update.description' => 'Changes a project; what is left out stays.',
    'mcp.tools.update.folder.description' => 'The full path of its folder on the host.',
    'mcp.tools.update.name.description' => 'The project\'s name.',
    'mcp.tools.update.project.description' => 'The number of the project.',

    // ----------[ Menus ]----------

    'menus.choose_server.title' => 'Which journal?',
    'menus.confirm_get.consequence' => 'They replace the files in this folder. The ones they replace are kept outside it.',
    'menus.confirm_get.keep' => 'Keep mine',
    'menus.confirm_get.move' => 'Get the files',
    'menus.confirm_get.title' => 'Get the files?',
    'menus.confirm_send.consequence' => 'They replace the files your journal has.',
    'menus.confirm_send.keep' => 'Keep the journal\'s',
    'menus.confirm_send.move' => 'Send my files',
    'menus.confirm_send.title' => 'Send your files?',
    'menus.folder_not_connected.open_project' => 'Open its project on your journal\'s Projects page and choose Link folder.',
    'menus.folder_not_connected.run_line' => 'Then paste the line it gives you here.',
    'menus.folder_not_connected.title' => 'This folder is not connected',
    'menus.link_confirm.after' => 'Agents of the journal then work in this folder, and the journal starts here.',
    'menus.link_confirm.prompt' => 'Link this folder to the journal?',
    'menus.link_confirm.title' => 'Link this folder',
    'menus.transfer_comparing.reading' => 'Reading this folder',
    'menus.transfer_comparing.title' => 'Comparing your files',
    'menus.transfer_moving.line' => 'This can take a minute.',
    'menus.transfer_moving.title' => 'Moving your files',

    // ----------[ Navigation ]----------

    'navigation.label' => 'Projects',

    // ----------[ Operation ]----------

    'operation.waiting_for_server' => 'Waiting for the server to release the folder.',

    // ----------[ Pages ]----------

    'pages.add_project.another_label' => 'Add another project',
    'pages.add_project.done_label' => 'Done',
    'pages.deleted_projects.backups' => '{0} No backups|{1} 1 backup, :time|[2,*] :count backups, latest :time',
    'pages.deleted_projects.empty_notice.text' => 'Backups of deleted projects show here.',
    'pages.deleted_projects.empty_notice.title' => 'No backups',
    'pages.deleted_projects.item' => ':name (project :number)',
    'pages.deleted_projects.restore' => 'Restore',
    'pages.deleted_projects.restore_question' => 'Restore the latest backup as a new project? Connect its folders again afterwards.',
    'pages.deleted_projects.restoring' => 'Restoring backup…',
    'pages.deleted_projects.title' => 'Backups',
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
    'pages.setups.new.create_label' => 'Create project',
    'pages.setups.new.creating_label' => 'Creating',
    'pages.setups.new.line' => 'The journal keeps its files in a new Git repository. You can publish it to GitHub later.',
    'pages.setups.new.name_hint' => 'You can change it later.',
    'pages.setups.new.name_label' => 'Name',
    'pages.setups.new.title' => 'Start a new project',
    'pages.setups.ready.line' => 'You can add more projects anytime from Projects.',
    'pages.setups.ready.primary.label' => 'Finish setup',
    'pages.setups.ready.title' => 'You\'re ready',
    'pages.unused_files.check' => 'Check now',
    'pages.unused_files.checking' => 'Checking storage…',
    'pages.unused_files.delete_all' => 'Delete unused files',
    'pages.unused_files.delete_all_question' => 'Delete all unused files? What is in them is lost; the files of deleted agents stay.',
    'pages.unused_files.deleted' => 'Unused files deleted.',
    'pages.unused_files.empty_notice.text' => 'Files no project uses show here. Only files that can be recreated are deleted automatically.',
    'pages.unused_files.empty_notice.title' => 'Nothing to review',
    'pages.unused_files.leftover' => ':name (project :number)',
    'pages.unused_files.leftovers' => 'Still cleaning up: :projects.',
    'pages.unused_files.title' => 'Cleanup',
    'pages.unused_files.way_line' => 'Look for project files that nothing uses any more.',

    // ----------[ Project Backup Report ]----------

    'project_backup_report.restore_damaged' => 'This backup is damaged and could not be opened. It was kept. Create a new backup.',
    'project_backup_report.restore_differs' => 'The backup test failed at :path. The backup was kept. Create a new one.',

    // ----------[ Project Connection ]----------

    'project_connection.no_copy' => 'No copy yet',

    // ----------[ Project Delete Dialog ]----------

    'project_delete_dialog.agents' => 'Agents in this project',
    'project_delete_dialog.backups' => '{0} No backup.|{1} 1 backup is kept.|[2,*] :count backups are kept.',
    'project_delete_dialog.line' => 'The agents below stop working in it, and everything listed below is deleted. Backups are kept.',
    'project_delete_dialog.no_agent' => 'No agents in this project.',
    'project_delete_dialog.volume' => 'Only in “:files”',

    // ----------[ Reader ]----------

    'reader.agents' => 'Agents',
    'reader.backup_not_tested' => 'Not tested yet.',
    'reader.backup_running' => 'Backing up',
    'reader.backup_tested' => 'Tested.',
    'reader.backup_testing' => 'Verifying backup…',
    'reader.backup_writing' => 'Creating backup…',
    'reader.backups' => 'Backups',
    'reader.files' => 'Files',
    'reader.in_use' => 'In use',
    'reader.kept_on_machine' => 'The files stay on :machine. Agents work on them through a driver in your terminal there.',
    'reader.last_backup' => 'Last backup :time',
    'reader.no_files' => 'This project has no files yet. Use :create for a folder on the server, or :connect to link a folder of your machine.',
    'reader.notice.no_reason' => 'No reason was given.',
    'reader.notice.reconnect' => 'Reconnect it, or choose another folder.',
    'reader.notice.storage' => ':storage: :status',
    'reader.on_machine' => 'On :machine',
    'reader.on_server' => 'On this server',
    'reader.run_on_server' => 'Run this on the server',
    'reader.server_needs_files' => 'Agents on the server cannot reach this folder. Connect a repository or upload the files.',
    'reader.space' => ':free of :total free',

    // ----------[ Reader Link Line ]----------

    'reader_link_line' => 'Run in your folder',

    // ----------[ Reader Linked Folder ]----------

    'reader_linked_folder' => 'Linked folder',

    // ----------[ Reader Open Line ]----------

    'reader_open_line' => 'Open in that folder',

    // ----------[ Refused ]----------

    'refused.access_given' => 'This folder is already shared with the server. Unlink it to remove access.',
    'refused.agent_working' => 'This agent is working. Change its folder when it is done.',
    'refused.backup_damaged' => 'This backup is damaged and cannot be restored. Make a new backup.',
    'refused.backup_folder_unwritable' => 'The journal cannot write to its backups folder. Run the update again, or give the agents\' Docker user access to it.',
    'refused.backup_key_missing' => 'Could not save the backup\'s encryption key. Check that the credentials service is running and try again.',
    'refused.backup_lfs' => ':path is a Git LFS file that has not been downloaded, so it cannot be backed up. Run git lfs pull and try again.',
    'refused.backup_no_capacity' => 'Not enough disk space for the backup. :missing more is needed.',
    'refused.backup_running' => 'A backup of this folder is running. Try again when it finishes.',
    'refused.backup_submodule' => 'The submodule :path stores its Git data outside the project, so it cannot be backed up. Run git submodule absorbgitdirs and try again.',
    'refused.backup_unsaved' => 'A file could not be saved, so no backup was made. Try again.',
    'refused.changes_unread' => 'Could not read the changes in this folder. Try again.',
    'refused.checkout_not_failed' => 'This folder did not fail, so it is not prepared again.',
    'refused.checkout_not_prepared' => 'Git could not prepare this folder. Try again in a moment.',
    'refused.copy_differs' => 'The copy does not match the folder, so the project keeps using the folder. It will try again later.',
    'refused.copy_failed' => 'Copying failed, so the project keeps using the folder. It will try again later.',
    'refused.disk_full' => 'Not enough disk space. :missing more is needed. Free some space under Cleanup.',
    'refused.empty_repository' => 'This repository has no commits yet, so it cannot be copied separately. Make a first commit, or use the project folder.',
    'refused.files_changed_since_looked' => 'The files changed, so nothing was deleted. Review them and try again.',
    'refused.folder_busy' => 'An agent is working in this folder. It will be moved later.',
    'refused.folder_changed' => 'This agent\'s folder is missing or has changed, so it cannot start. Reconnect or restore it on the project page.',
    'refused.folder_connected' => 'This folder is already connected to the project.',
    'refused.folder_linked' => 'This folder is linked on your machine, so agents reach it only through a driver in a terminal there.',
    'refused.folder_locked_by' => ':name is working in this folder. Use a separate copy, or wait until it is done.',
    'refused.folder_preparing' => 'The folder is still being prepared. The agent starts when it is ready.',
    'refused.host_folders_unavailable' => 'Folders on this server cannot be used here. Clone, import or transfer the project instead.',
    'refused.link_code_refused' => 'This link has expired or was already used. Create a new one on the project page.',
    'refused.loss_needs_user' => 'This project has unsaved work that would be lost. Review and confirm the delete on the project page.',
    'refused.no_checkout' => 'A subagent works in your project folder, and this turn has none. Choose a project with project_checkouts_create, then dispatch in your next turn.',
    'refused.no_git' => 'This folder is not a Git repository, so it cannot be copied separately. Run git init and make a first commit, or use the project folder.',
    'refused.not_linked' => 'No folder on your machine is linked yet.',
    'refused.not_reconnectable' => 'This folder is fine and needs no reconnecting.',
    'refused.operation_ended' => 'This task has already finished.',
    'refused.repository_not_started' => 'The Git repository of the new project could not be made. Try again.',
    'refused.restore_key_missing' => 'This backup cannot be restored because its encryption key is unreadable.',
    'refused.source_unreachable' => 'Agents cannot reach this project\'s folder yet. Connect a folder or check its files, then try again.',
    'refused.storage_not_deletable' => 'Only a separate copy that is ready can be deleted. A connected folder cannot.',
    'refused.storage_not_switchable' => 'Only a ready copy can be used as the project\'s files.',
    'refused.transfer_files_differ' => ':path did not arrive complete, so nothing changed. Send the files again.',
    'refused.transfer_history_refused' => 'The Git history holds a private file of your program or the journal\'s folder, so it was not sent. Send the files without the history.',
    'refused.transfer_list_changed' => 'Your files changed. Check them again before you send.',
    'refused.transfer_not_ready' => 'The files cannot be sent right now. Check your files again.',
    'refused.transfer_nothing_chosen' => 'Choose at least one file, or close this window.',
    'refused.transfer_path_unknown' => ':path is not in the list. Choose a file from the list.',
    'refused.transfer_remote_unreachable' => 'Could not get the project from its repository. Make the repository public over HTTPS, or send all files.',
    'refused.transfer_server_changed' => 'The files in the journal changed. Check them again before you send.',
    'refused.worktree_not_removed' => 'This worktree has changed since it was checked. Look at it again before you delete it.',

    // ----------[ Resource ]----------

    'resource.created_notice' => 'Project :number created.',
    'resource.link_line_notice' => 'Link for project :number is ready. Run it in your folder.',

    // ----------[ Running Storage Work ]----------

    'running_storage_work.line' => ':type running in project :number',

    // ----------[ Send Files Dialog ]----------

    'send_files_dialog.open' => 'Send files',

    // ----------[ Settings ]----------

    'settings.description.remakeable_volume_days' => 'Copies that can be recreated are deleted after this many days. Files with unsaved work are never deleted automatically.',
    'settings.label.remakeable_volume_days' => 'Keep copies for',
    'settings.unit.days' => 'days',

    // ----------[ Setups ]----------

    'setups.folder_option.option.line' => 'Connect a project on your machine.',
    'setups.folder_option.option.title' => 'Connect your local project',
    'setups.new_option.new_chat_label' => 'New project',
    'setups.new_option.option.line' => 'An empty project with its own Git repository.',
    'setups.new_option.option.title' => 'New project',

    // ----------[ Storage ]----------

    'storage.label.copy' => 'Separate copy',
    'storage.label.copy_on_branch' => 'Separate copy :branch',
    'storage.label.current' => 'Project files',
    'storage.label.earlier' => 'Earlier files, from :time',
    'storage.label.moved' => 'Files copied :time',
    'storage.label.restored' => 'Files restored :time',
    'storage.label.worktree' => 'Worktree',

    // ----------[ Storage Delete Dialog ]----------

    'storage_delete_dialog.backup' => 'Backup',
    'storage_delete_dialog.branch_commits' => 'Commits only here',
    'storage_delete_dialog.changed' => 'Changed files',
    'storage_delete_dialog.commits' => ':count commit|:count commits',
    'storage_delete_dialog.delete' => 'Delete',
    'storage_delete_dialog.deleting' => 'Deleting when no agent is using it…',
    'storage_delete_dialog.files' => 'Files',
    'storage_delete_dialog.ignored' => 'Ignored files',
    'storage_delete_dialog.line' => 'Everything listed below will be deleted.',
    'storage_delete_dialog.new' => 'New files',
    'storage_delete_dialog.no_tested_backup' => 'No tested backup.',
    'storage_delete_dialog.nothing_lost' => 'Nothing would be lost.',
    'storage_delete_dialog.reflog' => 'Unreachable commits (reflog)',
    'storage_delete_dialog.side' => 'Commits on other branches',
    'storage_delete_dialog.staged' => 'Staged files',
    'storage_delete_dialog.stash' => 'Stashed changes',
    'storage_delete_dialog.tested_backup' => 'Has a tested backup.',
    'storage_delete_dialog.title' => 'Delete this copy?',

    // ----------[ Storage Job ]----------

    'storage_job.gave_up' => 'Stopped after it failed several times: :error',
    'storage_job.trying_again' => 'Something went wrong on the server. Trying again in a minute.',

    // ----------[ Storage Operation Type ]----------

    'storage_operation_type.failed_label.backup' => 'Backup failed',
    'storage_operation_type.failed_label.copy' => 'Move failed',
    'storage_operation_type.failed_label.delete' => 'Delete failed',
    'storage_operation_type.failed_label.prepare' => 'Setup failed',
    'storage_operation_type.failed_label.restore' => 'Restore failed',
    'storage_operation_type.failed_label.transfer' => 'Transfer failed',
    'storage_operation_type.failed_label.unlink' => 'Unlink failed',

    // ----------[ Storage Status ]----------

    'storage_status.label.changed' => 'Different folder',
    'storage_status.label.deleting' => 'Deleting',
    'storage_status.label.missing' => 'Folder missing',
    'storage_status.label.not_checked' => 'Not checked yet',
    'storage_status.label.ready' => 'Ready',
    'storage_status.label.refused' => 'Folder unusable',
    'storage_status.label.unlinking' => 'Unlinking',
    'storage_status.label.waiting_for_access' => 'Waiting for server access',
    'storage_status.label.waiting_for_files' => 'Waiting for files',

    // ----------[ Storage Work Waiting ]----------

    'storage_work_waiting.for_running_work' => 'Waiting for other work in this folder to finish.',
    'storage_work_waiting.for_writer' => 'Waiting for :name to finish working in this folder.',

    // ----------[ Terminal Texts ]----------

    'terminal_texts.stub.no_link' => 'journal: this project has no confirmed server link.',
    'terminal_texts.stub.not_linked' => 'journal: :server is not a server linked to this project.',
    'terminal_texts.stub.server_name' => 'journal: --server needs a linked server name.',
    'terminal_texts.stub.several_journals' => 'journal: this folder is linked to more than one journal; pass --server followed by its name.',
    'terminal_texts.tools.arrival_not_told' => 'The journal could not be told the files arrived.',
    'terminal_texts.tools.choice_not_taken' => 'The journal did not take the choice. Look again and get.',
    'terminal_texts.tools.choose_preview_send_get' => 'Choose preview, send or get.',
    'terminal_texts.tools.choose_send_get' => 'Choose send or get.',
    'terminal_texts.tools.done' => 'Done. Replaced files are kept in :folder.',
    'terminal_texts.tools.files_not_downloaded' => 'The files could not be downloaded. Get them again.',
    'terminal_texts.tools.files_not_listed' => 'The files of this folder could not be listed.',
    'terminal_texts.tools.files_not_packed' => 'The journal could not pack the files. Look again and get.',
    'terminal_texts.tools.files_not_taken' => 'The journal did not take the files. Look again and send.',
    'terminal_texts.tools.history_heading' => 'History to send:',
    'terminal_texts.tools.history_holds_private_file' => 'The history holds a private file of your program or the journal\'s folder. Send without --history.',
    'terminal_texts.tools.history_not_read' => 'The history could not be read. Send without --history, or try again.',
    'terminal_texts.tools.history_summary' => ':commits commits, :bytes bytes, digest :digest',
    'terminal_texts.tools.journal_asked_for_file' => 'The journal asked for a file that is not offered: :path',
    'terminal_texts.tools.journal_files_unlisted' => 'The journal could not list its own files. Try again.',
    'terminal_texts.tools.journal_still_listing_files' => 'The journal is still listing its files. Try again in a minute.',
    'terminal_texts.tools.journal_still_packing_files' => 'The journal is still packing the files. Try again in a minute.',
    'terminal_texts.tools.journal_still_writing_files' => 'The journal is still writing your files. Look at the project page in a minute.',
    'terminal_texts.tools.journal_unreached' => 'The journal could not be reached.',
    'terminal_texts.tools.left_alone' => 'Left alone, changed here since you looked: :path',
    'terminal_texts.tools.list_not_taken' => 'The journal did not take the file list.',
    'terminal_texts.tools.not_done_changed' => 'Not done: the files above changed here since you looked. Replaced files are kept in :folder. Look again and get.',
    'terminal_texts.tools.nothing_get' => 'Nothing to get.',
    'terminal_texts.tools.nothing_send' => 'Nothing to send.',
    'terminal_texts.tools.path_outside' => 'The journal named a path outside this folder\'s files: :path',
    'terminal_texts.tools.sending_failed_journal_keeps' => 'Sending failed; the journal keeps its files. Look again and send.',
    'terminal_texts.tools.sent' => 'Sent. The journal now uses your files.',
    'terminal_texts.tools.sent_copy' => 'Sent. The journal keeps them as a copy; use it from the project page.',
    'terminal_texts.tools.transfer_not_started' => 'The journal did not start the transfer.',
    'terminal_texts.tools.usage_journal_tools_get' => 'Usage: journal tools get TRANSFER [PATH...].',
    'terminal_texts.tools.usage_journal_tools_preview' => 'Usage: journal tools preview send|get.',
    'terminal_texts.tools.usage_journal_tools_send' => 'Usage: journal tools send TRANSFER [--copy] [--history] [PATH...].',
    'terminal_texts.tools.usage_journal_tools_start' => 'Usage: journal tools start send|get.',
    'terminal_texts.transfer.failed_title' => 'Files not moved',
    'terminal_texts.transfer.stopping' => 'Stopping the transfer.',
    'terminal_texts.transfer.unmoved' => 'Your files could not be moved.',

    // ----------[ Title ]----------

    'title' => 'Projects',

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

    // ----------[ Unknown Volume ]----------

    'unknown_volume.agent_label' => 'Files of :name',
    'unknown_volume.label' => ':project: :files',
    'unknown_volume.line' => ':fault · created :made_on',

    // ----------[ Volume Fault ]----------

    'volume_fault.label.agent_deleted' => 'This agent is deleted. Review its files before deleting.',
    'volume_fault.label.left_after_work' => 'Left over from finished work. Deleted automatically later.',
    'volume_fault.label.not_current' => 'Contains unsaved work. Review it on the project page before deleting.',
    'volume_fault.label.not_recorded' => 'No project uses it',
    'volume_fault.label.other_labels' => 'Does not match its project',

    // ----------[ States ]----------

    'states.root.beside' => 'You also have the project :name, in :folder.',
    'states.root.changed' => 'Your projects changed. Each has all its files in the folder it has now:',
    'states.root.current' => 'You work in the project :name, in :folder.',
    'states.root.none' => 'You have no project now.',
];
