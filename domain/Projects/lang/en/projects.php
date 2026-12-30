<?php

declare(strict_types=1);

return [
    // ----------[ Copy ]----------

    'copy.save' => 'Save',
    'copy.user_only' => 'Only a user can change these copy settings.',

    // ----------[ Copy Setup ]----------

    'copy_setup.name' => 'Setup commands',

    // ----------[ Frontend ]----------

    'frontend.copy.prepare' => 'Setup commands',
    'frontend.copy.prepare_hint' => 'Also runs for agents without shell commands',
    'frontend.copy.also_send' => 'Extra files',
    'frontend.copy.paths' => 'One ignored file path per line',
    'frontend.copy.folders' => 'Linked folders',
    'frontend.checkout.checkout_changes_dialog.title' => 'Changed files',
    'frontend.docker.project_docker_dialog.title' => 'Docker',
    'frontend.form.folder_field.choose_a_folder' => 'Choose a folder',
    'frontend.form.folder_field.no_folder_chosen' => 'No folder chosen',
    'frontend.form.folder_field.no_folders_here' => 'No folders here',
    'frontend.form.folder_field.reading_folders' => 'Loading folders',
    'frontend.form.folder_field.search_folders' => 'Search folders',
    'frontend.form.folder_field.select' => 'Select',
    'frontend.reader.pages' => 'Project pages',
    'frontend.reader.project_tab' => 'Project',
    'frontend.transfer.transfer_dialog.unsupported' => 'Cannot be moved',
    'frontend.unused_files.more' => ':count more',

    // ----------[ Checkout Changes Dialog ]----------

    'checkout_changes_dialog.nothing_changed' => 'No changes since last commit',
    'checkout_changes_dialog.review' => 'Review',

    // ----------[ Bundle ]----------

    'bundle.owner' => 'Only the project’s owner can send its files.',

    // ----------[ Access ]----------

    'access.checking' => 'Access granted · Checking folder…',
    'access.confirm_again' => 'Say yes to this folder again on the server',
    'access.waiting_for_agents' => 'Waiting for running agents to finish',

    // ----------[ Actions ]----------

    'actions.access_cancelled' => 'Request cancelled',
    'actions.agents_stopped' => 'Agents stopped using folder',
    'actions.back_up' => 'Back up',
    'actions.backing_up' => 'Backing up · Agents waiting',
    'actions.cancel_access' => 'Cancel request',
    'actions.check_files' => 'Check files',
    'actions.checking_files' => 'Checking files…',
    'actions.clone' => 'Clone repository',
    'actions.connect' => 'Connect folder',
    'actions.connect_submit' => 'Connect',
    'actions.delete_question' => 'Delete this project?',
    'actions.deleted' => 'Project deleted',
    'actions.docker_turned_off' => 'Docker off · Images and data kept',
    'actions.docker_turned_on' => 'Docker starts with agents\' next turn',
    'actions.files_kept' => 'Files kept on your machine',
    'actions.files_used' => 'Using these files',
    'actions.folder_connected' => 'Folder connected · Checking before use',
    'actions.folder_label' => 'Folder on the server',
    'actions.folder_placeholder' => '/srv/projects/atlas',
    'actions.folder_reconnected' => 'Folder reconnected · Checking before use',
    'actions.folder_unlinked' => 'Folder unlinked',
    'actions.keep_files' => 'Keep files',
    'actions.label' => 'New project',
    'actions.link' => 'Link folder',
    'actions.make_place' => 'Create folder',
    'actions.making_place' => 'Creating folder…',
    'actions.move' => 'Move to server',
    'actions.moving' => 'Copying files · Switch to the copy when ready',
    'actions.reconnect' => 'Reconnect',
    'actions.reconnect_submit' => 'Reconnect',
    'actions.restore' => 'Restore',
    'actions.restore_question' => 'Restore this backup? The current files are kept.',
    'actions.restoring' => 'Restoring backup…',
    'actions.start_chat' => 'Start chat',
    'actions.stop_agents' => 'Stop agents',
    'actions.turn_off_docker' => 'Turn off Docker',
    'actions.turn_on_docker' => 'Turn on Docker',
    'actions.unlink' => 'Unlink :folder',
    'actions.unlink_folder' => 'Unlink folder',
    'actions.unlink_question' => 'Unlink this folder? Your files stay where they are; agents stop using it.',
    'actions.unlinking' => 'Unlinking folder · Files stay in place',
    'actions.use_files' => 'Use “:files”',
    'actions.use_files_question' => 'Use these files from now on? New agents start in them. The current files are kept.',

    // ----------[ Add Project Dialog ]----------

    'add_project_dialog.line' => 'More projects can be added later',
    'add_project_dialog.question' => 'Where is your project?',
    'add_project_dialog.title' => 'Add project',

    // ----------[ Addressed Record ]----------

    'addressed_record.open_label' => 'Open project',

    // ----------[ Agent Projects ]----------

    'agent_projects.add' => 'Add',
    'agent_projects.add_copy' => 'Add a copy',
    'agent_projects.added' => 'Project added · Agent works there from its next message',
    'agent_projects.beside' => 'Added · :folder',
    'agent_projects.line' => 'The agent can read and write in every project it has.',
    'agent_projects.title' => 'Projects of :agent',
    'agent_projects.works_here' => 'Works here · :folder',

    // ----------[ Agent Setting ]----------

    'agent_setting.change' => 'Add or remove…',
    'agent_setting.none' => 'No project',
    'agent_setting.title' => 'Project',

    // ----------[ Agents Reader Extension ]----------

    'agents_reader_extension.not_writing' => 'Not editing',
    'agents_reader_extension.section' => 'Agents working here',
    'agents_reader_extension.unknown_agent' => 'An agent',
    'agents_reader_extension.writing' => 'Editing files',

    // ----------[ Back Up Project Storage ]----------

    'back_up_project_storage.restore_key_missing' => 'Could not read the encryption key, so the backup was not tested. The backup was kept.',

    // ----------[ Backup Disk ]----------

    'backup_disk.label.other' => 'Stored on another disk',
    'backup_disk.label.same' => 'Same disk · Not protected from disk failure',
    'backup_disk.label.unknown' => 'Disk unknown',

    // ----------[ Card ]----------

    'card.from_project.badge' => 'Project',
    'card.from_project.label' => 'Project :number',

    // ----------[ Checkout Card ]----------

    'checkout_card.status.ended' => 'Closed',
    'checkout_card.status.failed' => 'Failed',
    'checkout_card.status.preparing' => 'Preparing',
    'checkout_card.status.ready' => 'Ready',

    // ----------[ Checkout Menu ]----------

    'checkout_menu.switched' => 'Folder changed · Agent will use it when ready',
    'checkout_menu.use_project_folder' => 'Use project folder',
    'checkout_menu.use_separate_copy' => 'Use separate copy',

    // ----------[ Choices ]----------

    'choices.busy_line' => ':source · Another agent is working here',
    'choices.copy.line' => 'Work in a copy on its own branch',
    'choices.copy.unavailable' => 'Only for a project with Git',
    'choices.folder.busy' => 'Another agent is working here',
    'choices.folder.line' => 'Work directly in the project\'s files',
    'choices.local_start.connecting_title' => 'Connecting a project on your machine',
    'choices.local_start_hint' => 'Run this in your project\'s folder. It links the folder and starts the chat there.',
    'choices.local_start_label' => 'On your machine',
    'choices.local_start_line' => 'Run one command in your project\'s folder',
    'choices.preparing_line' => 'Preparing the files',
    'choices.unready_line' => 'Files not ready · Open project for details',

    // ----------[ Clone Repository Dialog ]----------

    'clone_repository_dialog.cloning' => 'Cloning the repository…',
    'clone_repository_dialog.notice' => '{0} Clones :repository without an account. Every agent can open the files.|{1} Clones :repository with your account :accounts. Every agent can open the files.|[2,*] Clones :repository with one of your accounts: :accounts. Every agent can open the files.',
    'clone_repository_dialog.submit' => 'Clone',
    'clone_repository_dialog.unreadable' => 'Could not read the branches. The repository must be public, or on a Git server you connected.',

    // ----------[ Docker ]----------

    'docker.deleted_too' => 'Its Docker images, containers and databases are deleted too. They cannot be restored.',
    'docker.disk' => 'Disk',
    'docker.disk_space' => ':free free of :total',
    'docker.last_used' => 'Last used',
    'docker.not_started' => 'Not started',
    'docker.not_used' => 'Docker unused · Starts when an agent needs it',
    'docker.note' => 'Agents in the project folder share databases · Separate copies start empty',
    'docker.off' => 'Docker off · Turn it on for this project',
    'docker.refused' => 'Not started: the folder contains a journal key, such as in a .journal.bak folder. Delete the key and start the agent again.',
    'docker.running' => 'Running',
    'docker.state' => 'Docker',
    'docker.stopped' => 'Stopped',
    'docker.title' => 'Docker',
    'docker.unknown' => 'Unknown',

    // ----------[ Domain ]----------

    'domain.description' => 'Give agents a folder or a repository to work in, on your machine or on the server.',
    'domain.title' => 'Projects',

    // ----------[ Earlier Install ]----------

    'earlier_install.day_format' => 'D MMM',
    'earlier_install.day_in_month_format' => 'D',
    'earlier_install.days' => ':first to :last',
    'earlier_install.delete_label' => 'Delete :folders',
    'earlier_install.delete_line' => ':name. Their contents will be lost, also for other journals still using them.',
    'earlier_install.delete_part' => 'Delete this folder?',
    'earlier_install.delete_part_line' => ':name. Its contents will be lost, also for other journals still using it.',
    'earlier_install.delete_part_sized' => 'Delete this folder, :size?',
    'earlier_install.delete_question' => 'Delete :what?',
    'earlier_install.folders' => '{1} 1 folder|[2,*] :count folders',
    'earlier_install.label' => 'Earlier install · :days',
    'earlier_install.unknown_label' => 'Unknown install · :days',

    // ----------[ Empty Notice ]----------

    'empty_notice.text' => 'Folders for agent work',
    'empty_notice.title' => 'No projects yet',

    // ----------[ Filters ]----------

    'filters.list.label.all' => 'All',
    'filters.list.label.ready' => 'Ready',
    'filters.unused_files.label.all' => 'All',
    'filters.unused_files.label.lost' => 'Unsaved work',
    'filters.unused_files.label.remakeable' => 'Can be recreated',
    'filters.unused_files.label.unrecognised' => 'Unknown',

    // ----------[ Folder Check ]----------

    'folder_check.broke_off' => 'The folder could not be checked. Try again.',
    'folder_check.link' => 'This folder is a symbolic link to :target. Connect the target folder directly.',
    'folder_check.missing' => 'The folder does not exist.',
    'folder_check.mount' => 'Another disk is mounted inside the folder at :folder. Connect a folder without one.',
    'folder_check.name_clash' => ':first and :second differ only in letter case, and this disk may treat them as one file.',
    'folder_check.not_writable' => ':user cannot write to :folder. Give it write access.',
    'folder_check.outside_git' => 'The Git data is stored outside this folder, at :folder. The agent can work in a separate copy instead.',
    'folder_check.refused_by_docker' => 'Docker would not share :folder. On a Mac, allow it in Docker Desktop under Settings, Resources, File sharing.',
    'folder_check.replaced' => 'A different folder is now at this location. Confirm it before agents use it.',
    'folder_check.slow' => 'The disk is slow, and the folder is still being checked. Try again.',

    // ----------[ Folder Matches ]----------

    'folder_matches.count_line_of.1_folder_below' => '1 folder in :home',
    'folder_matches.folders_below' => ':count folders in :home',
    'folder_matches.no_match_text' => 'No matches for ":words" in :home',

    // ----------[ Folder Mode ]----------

    'folder_mode.project_folder' => 'Project folder',
    'folder_mode.separate_copy' => 'Separate copy',
    'folder_mode.worktree' => 'Separate copy',

    // ----------[ From Project ]----------

    'from_project.with_meta' => 'Project :number',

    // ----------[ Get Files Dialog ]----------

    'get_files_dialog.open' => 'Get files',

    // ----------[ Import Refused ]----------

    'import_refused.because' => 'The instructions import :chain, which cannot be read: :reason Fix that line to start the agent.',
    'import_refused.cycle' => 'it imports itself.',
    'import_refused.outside' => 'it is outside the project folder.',
    'import_refused.private' => 'it is a private file.',

    // ----------[ Instructions ]----------

    'instructions.project_folder' => 'The agent\'s project folder',
    'instructions.project_name' => 'The name of the project the agent works in',

    // ----------[ Link Script ]----------

    'link_script.confirm' => 'Link :folder to the journal at :address? Press Enter to link it, or Ctrl+C to stop.',
    'link_script.curl_missing' => 'curl is missing',
    'link_script.failed' => 'The link failed: :reason.',
    'link_script.in_git' => 'the folder .journal is already in Git: remove it with git rm -r --cached .journal, then run the line again',
    'link_script.installing' => 'Installing the journal command on this machine.',
    'link_script.key_in_git' => 'Git would still include the journal\'s key: add .journal/ to the project\'s .gitignore, then run the line again',
    'link_script.linked' => 'This folder is linked to the journal at :address.',
    'link_script.no_commit' => 'the downloaded journal release has no commit',
    'link_script.no_exclude_file' => 'Git did not report where its exclude file is',
    'link_script.not_downloaded' => 'the journal\'s release could not be downloaded: check your internet connection and run the line again',
    'link_script.not_installed' => 'the journal command could not be installed',
    'link_script.not_linked' => 'the folder was not linked: run the line again to link it',
    'link_script.not_noted' => 'the link could not be saved on this machine',
    'link_script.not_on_path' => ':folder is not on your PATH; add it, or start a chat here with: :folder/journal',
    'link_script.not_unpacked' => 'the journal\'s release could not be unpacked',
    'link_script.old_function_removed' => 'Removed the old journal function from :file; open a new terminal before you run journal.',
    'link_script.older_folder_kept' => 'the older .journal folder could not be renamed',
    'link_script.older_folder_renamed' => 'The older .journal folder was renamed to :name.',
    'link_script.other_program' => 'Another program called journal is in :folder and was not changed; start a chat here with: sh .journal/journal',
    'link_script.refused' => 'the journal refused the link: create a new link command on the project\'s page',
    'link_script.tar_missing' => 'tar is missing',

    // ----------[ Link Status ]----------

    'link_status.label.linked' => 'Linked',
    'link_status.label.waiting_for_its' => 'Waiting for folder',

    // ----------[ Marks ]----------

    'marks.folder_command' => 'Command on your machine',
    'marks.folder_file' => 'File on your machine',

    // ----------[ Mcp ]----------

    'mcp.tools.backups_create.description' => 'Back up everything in a project\'s own folder, encrypted, with its key kept elsewhere. The backup is written after the call; agents stop writing in the folder while it is made.',
    'mcp.tools.backups_create.project.description' => 'The id of the project.',
    'mcp.tools.backups_restore.backup.description' => 'The backup, by its id.',
    'mcp.tools.backups_restore.description' => 'Restore a backup of a project into a new volume beside its current files, for you to look at. The current files stay as they are, and the restore is made after the call.',
    'mcp.tools.checkouts_create.description' => 'Gives you the project folder itself, or a separate copy of it on a branch of your own, to work in.',
    'mcp.tools.checkouts_create.mode.description' => 'project-folder to work in the folder itself, separate-copy for a full copy on a branch of your own that is never merged by itself.',
    'mcp.tools.checkouts_create.project.description' => 'The id of the project.',
    'mcp.tools.create.branch.description' => 'The branch of the remote to clone; its default branch when left out.',
    'mcp.tools.create.description' => 'Creates a project with the next project number, in a folder on the host or cloned from a public Git repository.',
    'mcp.tools.create.folder.description' => 'The full path of its folder on the host; leave it out for a clone of a remote.',
    'mcp.tools.create.name.description' => 'The project\'s name.',
    'mcp.tools.create.remote.description' => 'The address of a Git repository to clone the project from: a public one, or one on a Git server that this chat may use.',
    'mcp.tools.delete.description' => 'Deletes a project.',
    'mcp.tools.delete.project.description' => 'The id of the project.',
    'mcp.tools.docker.action.description' => 'enable lets the project\'s agents use a Docker of their own, apart from everyone else\'s; disable stops it, keeping its data. A running agent gets it in its next session.',
    'mcp.tools.docker.description' => 'Switches the Docker of a project on or off for its agents. Only the person the project belongs to, or an agent working for them, may.',
    'mcp.tools.docker.done' => 'Switched a project\'s Docker',
    'mcp.tools.docker.project.description' => 'The id of the project.',
    'mcp.tools.folder_read.description' => 'Reads a text file in the folder on the user\'s machine. Gives its text and its version, which folder_write asks for.',
    'mcp.tools.folder_read.done' => 'Read a file on your machine',
    'mcp.tools.folder_read.file_path.description' => 'The path of the file from the root of the folder.',
    'mcp.tools.folder_result.description' => 'Gives what a command of folder_run printed so far and whether it ended. Waits up to 20 seconds for its end.',
    'mcp.tools.folder_result.done' => 'Read the output of a command on your machine',
    'mcp.tools.folder_result.id.description' => 'The id folder_run gave.',
    'mcp.tools.folder_run.description' => 'Runs a shell command in the folder on the user\'s machine, in a container without network. Use it to search, list, test and use Git. After 20 seconds it answers that the command still runs, with an id for folder_result.',
    'mcp.tools.folder_run.done' => 'Ran a command on your machine',
    'mcp.tools.folder_run.git_tamed' => 'Your command made a Git repository in the folder on the machine of your user. Git runs no program there that an agent named, so that repository kept only plain settings, such as its remotes and branches. Its hooks and its earlier settings stand beside it with -not-used behind their name.',
    'mcp.tools.folder_run.line.description' => 'The shell command. It starts in the root of the folder.',
    'mcp.tools.folder_stop.description' => 'Stops a command of folder_run that you started, and gives what it printed. Waits up to 20 seconds for its end.',
    'mcp.tools.folder_stop.done' => 'Stopped a command on your machine',
    'mcp.tools.folder_stop.id.description' => 'The id folder_run gave.',
    'mcp.tools.folder_write.description' => 'Writes a text file in the folder on the user\'s machine: the whole file, or one piece of it. Refused when the file changed since you read it.',
    'mcp.tools.folder_write.done' => 'Changed a file on your machine',
    'mcp.tools.folder_write.file_path.description' => 'The path of the file from the root of the folder.',
    'mcp.tools.folder_write.replace.description' => 'The exact piece to replace by text, which has to be in the file once. Leave it out to write the whole file.',
    'mcp.tools.folder_write.text.description' => 'The new text of the file, or of the piece.',
    'mcp.tools.folder_write.version.description' => 'The version folder_read gave, or new for a file that is not there yet.',
    'mcp.tools.index.description' => 'Lists the projects a page at a time, newest first, with their id, number and name.',
    'mcp.tools.update.description' => 'Changes a project; what is left out stays.',
    'mcp.tools.update.folder.description' => 'The full path of its folder on the host.',
    'mcp.tools.update.name.description' => 'The project\'s name.',
    'mcp.tools.update.project.description' => 'The id of the project.',
    'mcp.tools.update.short_name.description' => 'The 2 to 5 capitals or digits that stand before the number of its tasks, such as AJ.',

    // ----------[ Menus ]----------

    'menus.allow_agents.after' => 'Agents can read and change all files and run commands · Only in this folder · First start may take a minute',
    'menus.allow_agents.prompt' => 'Let agents on your server work in this folder?',
    'menus.allow_agents.title' => 'Allow agents',
    'menus.choose_server.title' => 'Which journal?',
    'menus.confirm_get.consequence' => 'Replaces files in this folder · Previous files kept outside it',
    'menus.confirm_get.keep' => 'Keep mine',
    'menus.confirm_get.move' => 'Get the files',
    'menus.confirm_get.title' => 'Get the files?',
    'menus.confirm_send.consequence' => 'Replaces the journal’s files',
    'menus.confirm_send.keep' => 'Keep the journal\'s',
    'menus.confirm_send.move' => 'Send my files',
    'menus.confirm_send.title' => 'Send your files?',
    'menus.folder_not_connected.open_project' => 'Open its project on your journal\'s Projects page and choose Link folder.',
    'menus.folder_not_connected.run_line' => 'Paste the line here',
    'menus.folder_not_connected.title' => 'Folder not connected',
    'menus.link_confirm.after' => 'Agents work in this folder · Journal starts here',
    'menus.link_confirm.prompt' => 'Link this folder to the journal?',
    'menus.link_confirm.title' => 'Link this folder',
    'menus.transfer_comparing.reading' => 'Reading this folder',
    'menus.transfer_comparing.title' => 'Comparing your files',
    'menus.transfer_moving.line' => 'This may take a minute',
    'menus.transfer_moving.title' => 'Moving your files',
    'menus.unknown_folder.after' => 'Continue only if you linked this folder · This journal can start agents and run commands on your machine',
    'menus.unknown_folder.prompt' => 'Start the journal in this folder?',
    'menus.unknown_folder.title' => 'First start in this folder',

    // ----------[ Navigation ]----------

    'navigation.label' => 'Projects',
    'navigation.words' => 'repositories, code',

    // ----------[ Operation ]----------

    'operation.waiting_for_server' => 'Waiting for the folder',

    // ----------[ Overview ]----------

    'overview.heading' => 'Your projects',
    'overview.left_out' => '{1} - One more project folder: find it with projects_index.|[2,*] - :count more project folders: find them with projects_index.',

    // ----------[ Page ]----------

    'page.about.added' => 'Added',
    'page.about.added_by' => 'Added by',
    'page.about.letters' => 'Task prefix',
    'page.about.number' => 'Number',
    'page.about.title' => 'About',
    'page.agents.none' => 'No agents work in this project. Start a chat and choose an agent.',
    'page.backups.none' => 'No backup yet. A backup holds the files and their Git history.',
    'page.chats.title' => 'Chats',
    'page.docker.last_used' => 'Last used :time',
    'page.docker.off' => 'Off',
    'page.docker.off_line' => 'Agents cannot start containers here. The images and data from before are kept.',
    'page.docker.on' => 'On',
    'page.docker.on_line' => 'Agents may start containers, such as a database. Each separate copy has its own.',
    'page.facts.agents' => '{0} No agents|{1} 1 agent|[2,*] :count agents',
    'page.facts.docker_off' => 'Docker off',
    'page.facts.docker_on' => 'Docker on',
    'page.facts.writing' => '{1} 1 editing|[2,*] :count editing',
    'page.import.again' => 'Clone again',
    'page.import.again_question' => 'Clone the latest commit again?',
    'page.import.again_started' => 'Cloning latest commit…',
    'page.import.coming.chats_wait' => 'New chats start once files arrive',
    'page.import.coming.title' => 'Getting the files',
    'page.import.failed.title' => 'Clone failed',
    'page.import.state.coming' => 'Cloning…',
    'page.import.state.failed' => 'No files',
    'page.moments.added' => 'Project added',
    'page.moments.backed_up' => 'Backed up',
    'page.moments.backed_up_and_tested' => 'Backed up and tested',
    'page.moments.copy' => ':name got a separate copy',
    'page.moments.copy_on_branch' => ':name got a separate copy, branch :branch',
    'page.moments.got' => '{0} Files sent to your machine|{1} 1 file sent to your machine|[2,*] :count files sent to your machine',
    'page.moments.moved' => 'Files copied to the server',
    'page.moments.restored' => 'Files restored from a backup',
    'page.moments.sent' => '{0} Files sent from your machine|{1} 1 file sent from your machine|[2,*] :count files sent from your machine',
    'page.moments.started' => ':name started working here',
    'page.moments.title' => 'Activity',
    'page.notices.agents_go_on' => 'File transfers are paused until the machine is back · Agents use the server files',
    'page.notices.agents_wait' => 'Agents are waiting for the machine',
    'page.notices.offline' => ':computer is not connected',
    'page.places.agents_work_here' => 'Agents work with these files.',
    'page.places.checked' => ':state, checked :time',
    'page.places.cloning' => 'Cloning',
    'page.places.computer' => 'Your machine',
    'page.places.connected' => 'Connected',
    'page.places.kept' => 'Not in use · Kept until you delete them',
    'page.places.last_sent' => '{0} Last sent :time|{1} Last sent :time, 1 file|[2,*] Last sent :time, :count files',
    'page.places.never_sent' => 'Never sent',
    'page.places.no_server_files' => 'No files here yet. Send them, so agents can also work while your machine is off.',
    'page.places.no_server_files_clone' => 'No files here yet. Clone the repository or send the files, so agents can also work while your machine is off.',
    'page.places.not_connected' => 'Not connected',
    'page.places.server' => 'This server',
    'page.places.use' => 'Use these files',
    'page.removal.delete' => 'Delete this project',
    'page.removal.files_lost' => 'Its files, separate copies and Docker data on this server are deleted. Backups and folders on your machine stay.',
    'page.removal.folder_stays' => 'Its agents stop working in it. The folder with your files stays where it is.',
    'page.removal.nothing_lost' => 'Nothing is lost: it has no files.',
    'page.removal.title' => 'Danger zone',
    'page.removal.unlink_line' => 'Your files stay where they are. Agents stop using this folder.',
    'page.state.computer_offline' => 'Machine not connected',
    'page.state.no_files' => 'No files yet',
    'page.state.no_server_files' => 'No files on this server yet',
    'page.state.ready' => 'Ready',
    'page.ways.computer' => 'On your machine',
    'page.ways.computer_line' => 'Run a command in the project folder',
    'page.ways.empty' => 'Empty project',
    'page.ways.empty_line' => 'Create an empty server folder',
    'page.ways.folder' => 'In a folder on this server',
    'page.ways.folder_line' => 'Choose a folder for agents',
    'page.ways.title' => 'Add project files',

    // ----------[ Pages ]----------

    'pages.add_project.another_label' => 'Add another project',
    'pages.add_project.done_label' => 'Done',
    'pages.deleted_projects.backups' => '{0} No backups|{1} 1 backup, :time|[2,*] :count backups, latest :time',
    'pages.deleted_projects.empty_notice.text' => 'Backups of deleted projects',
    'pages.deleted_projects.empty_notice.title' => 'No backups',
    'pages.deleted_projects.item' => ':name (project :number)',
    'pages.deleted_projects.restore' => 'Restore',
    'pages.deleted_projects.restore_question' => 'Restore the latest backup as a new project? Connect its folders again afterwards.',
    'pages.deleted_projects.restoring' => 'Restoring backup…',
    'pages.deleted_projects.title' => 'Deleted projects',
    'pages.setups.connect.line' => 'Where is your project?',
    'pages.setups.connect.title.connect_a_project' => 'Connect a project',
    'pages.setups.connect.title.connect_another_project' => 'Connect another project',
    'pages.setups.connected.another_label' => 'Connect another project',
    'pages.setups.connected.line' => 'Ready for agents',
    'pages.setups.connected.primary.label' => 'Continue',
    'pages.setups.connected.title' => 'Project connected',
    'pages.setups.folder' => 'Folders in :home_folder',
    'pages.setups.folder.bridge_note' => 'Turn on folder access in the installer to see your folders here.',
    'pages.setups.folder.empty_text' => 'No folders inside',
    'pages.setups.folder.line' => 'Select a project folder',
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
    'pages.setups.local.bridge_note' => 'Turn on folder access in the installer to see your folders here.',
    'pages.setups.local.command_line' => 'Run this in your project\'s folder:',
    'pages.setups.local.continue_label' => 'Continue',
    'pages.setups.local.ended_text' => 'Create a new command and run it in your project\'s folder.',
    'pages.setups.local.ended_title' => 'Command expired',
    'pages.setups.local.expires_label' => 'Expires at',
    'pages.setups.local.line' => 'Agents work in your folder · No copy made',
    'pages.setups.local.new_command_label' => 'New command',
    'pages.setups.local.step_lines.agents_run_in' => 'Agents run in your project\'s folder.',
    'pages.setups.local.step_lines.they_use_your' => 'Uses your own Claude or Codex sign-in',
    'pages.setups.local.step_lines.your_machine_must' => 'Your machine must stay on',
    'pages.setups.local.title' => 'Project on your machine',
    'pages.setups.local.waiting_label' => 'Waiting for command',
    'pages.setups.new.branch_label' => 'Branch',
    'pages.setups.new.branch_search_label' => 'Search branches',
    'pages.setups.new.branches_failure' => 'Could not read the branches. Use the address of a public repository, or of one on a Git server you connected.',
    'pages.setups.new.choice_label' => 'From your accounts',
    'pages.setups.new.choice_search_label' => 'Search repositories',
    'pages.setups.new.create_label' => 'Create project',
    'pages.setups.new.creating_label' => 'Creating',
    'pages.setups.new.line' => 'The journal keeps its files in a new Git repository.',
    'pages.setups.new.name_hint' => 'Can be changed later',
    'pages.setups.new.name_label' => 'Name',
    'pages.setups.new.reading_branches_label' => 'Reading branches',
    'pages.setups.new.remote_hint' => 'Optional: the address of a repository to clone · Public, or on a Git server you connected',
    'pages.setups.new.remote_label' => 'Repository',
    'pages.setups.new.title' => 'Start a new project',
    'pages.setups.ready.line' => 'Add more projects from Projects',
    'pages.setups.ready.primary.label' => 'Finish setup',
    'pages.setups.ready.title' => 'You\'re ready',
    'pages.unused_files.check' => 'Check now',
    'pages.unused_files.checking' => 'Checking storage…',
    'pages.unused_files.delete_all' => 'Delete unused files',
    'pages.unused_files.delete_all_line' => 'Their contents will be lost. Files of deleted agents and of earlier installs are kept.',
    'pages.unused_files.delete_all_question' => 'Delete all unused files?',
    'pages.unused_files.deleted' => 'Unused files deleted',
    'pages.unused_files.empty_notice.text' => 'Unused project files · Only files that can be recreated are deleted automatically',
    'pages.unused_files.empty_notice.title' => 'Nothing to review',
    'pages.unused_files.kept_copies' => 'Unsaved work in copies: :agents',
    'pages.unused_files.leftover' => ':name (project :number)',
    'pages.unused_files.leftovers' => 'Still cleaning up: :projects',
    'pages.unused_files.title' => 'Cleanup',
    'pages.unused_files.way_line' => 'Find unused project files',

    // ----------[ Project Added Dialog ]----------

    'project_added_dialog.line' => 'Ready for agents',
    'project_added_dialog.title' => ':name is added',

    // ----------[ Project Backup Report ]----------

    'project_backup_report.restore_damaged' => 'This backup is damaged and could not be opened. It was kept. Create a new backup.',
    'project_backup_report.restore_differs' => 'The backup test failed at :path. The backup was kept. Create a new one.',

    // ----------[ Project Delete Dialog ]----------

    'project_delete_dialog.agents' => 'Agents in this project',
    'project_delete_dialog.backups' => '{0} No backup.|{1} 1 backup is kept.|[2,*] :count backups are kept.',
    'project_delete_dialog.line' => 'The agents below stop working in it, and everything listed below is deleted. Backups and folders on your machine stay.',
    'project_delete_dialog.no_agent' => 'No agents in this project.',
    'project_delete_dialog.no_project' => 'No project',
    'project_delete_dialog.volume' => 'Only in “:files”',

    // ----------[ Reader ]----------

    'reader.agents_allowed' => 'Agents on the server work in this folder on your machine',
    'reader.backup_line' => ':test · :disk',
    'reader.backup_not_tested' => 'Not tested',
    'reader.backup_running' => 'Backing up',
    'reader.backup_tested' => 'Tested',
    'reader.backup_testing' => 'Testing backup…',
    'reader.backup_writing' => 'Creating backup…',
    'reader.backups' => 'Backups',
    'reader.files' => 'Files',
    'reader.kept_on_machine' => 'Files stay on :machine · Agents work there in your terminal',
    'reader.last_backup' => 'Last backup :time',
    'reader.notice.no_reason' => 'No reason provided',
    'reader.notice.reconnect' => 'Reconnect or choose another folder',
    'reader.notice.storage' => ':storage: :status',
    'reader.run_on_server' => 'Run this on the server',
    'reader.server_needs_files' => 'Agents on the server cannot reach this folder. Clone its repository or send the files.',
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
    'refused.checkout_not_failed' => 'This folder is ready, so there is nothing to try again.',
    'refused.checkout_not_prepared' => 'Git could not prepare this folder. Try again in a moment.',
    'refused.copy_differs' => 'The copy does not match the folder, so the project keeps using the folder. It will try again later.',
    'refused.copy_failed' => 'Copying failed, so the project keeps using the folder. It will try again later.',
    'refused.disk_full' => 'Not enough disk space. :missing more is needed. Free some space under Cleanup.',
    'refused.empty_repository' => 'This repository has no commits yet, so it cannot have a separate copy. Make a first commit, or use the project folder.',
    'refused.files_not_checked' => 'Files are being checked. Try again in a moment.',
    'refused.files_changed_since_looked' => 'The files changed, so nothing was deleted. Review them and try again.',
    'refused.folder_agents_not_allowed' => 'Agents may not work in this folder. Allow it on that machine with: journal agents allow',
    'refused.folder_busy' => 'An agent is working in this folder. It will be moved later.',
    'refused.folder_changed' => 'This agent\'s folder is missing or has changed, so it cannot start. Reconnect or restore it on the project page.',
    'refused.folder_connected' => 'This folder is already connected to the project.',
    'refused.folder_file_busy' => 'Nothing was done with :path, as others wait for a machine now. Try the same again in a few seconds.',
    'refused.folder_file_changed' => ':path changed since you read it. Read it again, then write.',
    'refused.folder_file_failed' => ':path could not be used: :reason',
    'refused.folder_file_large' => ':path is too large to read at once. Read a part of it with folder_run.',
    'refused.folder_file_missing' => ':path is not there.',
    'refused.folder_file_no_reason' => 'the command did not end in time',
    'refused.folder_file_piece' => 'The piece to replace is not in :path exactly once. Give a longer piece.',
    'refused.folder_file_still_runs' => 'The machine still works on :path. Ask folder_result with the id :work how it ended before you try again.',
    'refused.folder_linked' => 'This folder is linked on your machine, so agents can only work in it from a terminal there.',
    'refused.folder_locked_by' => ':name is working in this folder. Use a separate copy, or wait until it is done.',
    'refused.folder_not_shared' => 'Subagents of the journal work in a container, and :project has no files there: the folder on the machine of your user is never shared. Ask your user to open :address and choose “:button”, then dispatch again once the page says Ready. Until then do the work yourself.',
    'refused.folder_preparing' => 'The folder is still being prepared. The agent starts when it is ready.',
    'refused.has_files' => 'This project already has files on this server.',
    'refused.host_folders_unavailable' => 'Folders on this server cannot be used here. Clone, import or transfer the project instead.',
    'refused.import_not_failed' => 'These files did not fail, so there is nothing to try again.',
    'refused.import_source_gone' => 'The account was disconnected before the files arrived.',
    'refused.letters_taken' => 'Another project uses the prefix :letters. Choose another one.',
    'refused.link_code_refused' => 'This link has expired or was already used. Create a new one on the project page.',
    'refused.loss_needs_user' => 'This project has unsaved work that would be lost. Review and confirm the delete on the project page.',
    'refused.machine_offline' => 'The machine with this folder is offline. Turn it on and try again.',
    'refused.no_checkout' => 'A subagent works in the project folder of its agent, and this turn has none.',
    'refused.no_git' => 'This folder is not a Git repository, so it cannot have a separate copy. Run git init and make a first commit, or use the project folder.',
    'refused.no_repository' => 'This project has no repository that can be cloned over HTTPS. Send the files instead.',
    'refused.not_linked' => 'No folder on your machine is linked yet.',
    'refused.not_reconnectable' => 'This folder is connected. Nothing to reconnect.',
    'refused.operation_ended' => 'This is already done.',
    'refused.repository_cloning' => 'The repository of :project is being cloned for the agents. Dispatch again in a minute.',
    'refused.repository_not_started' => 'The Git repository could not be created. A repository to clone must be public over HTTPS. Try again.',
    'refused.restore_key_missing' => 'This backup cannot be restored because its encryption key is unreadable.',
    'refused.source_unreachable' => 'This project has no files agents can reach yet. Clone its repository, send its files or connect a server folder on the project page, then try again.',
    'refused.storage_not_deletable' => 'Only a separate copy that is ready can be deleted. A connected folder cannot.',
    'refused.storage_not_switchable' => 'Only a ready copy can be used as the project\'s files.',
    'refused.transfer_files_differ' => ':path did not arrive completely, so nothing changed. Send the files again.',
    'refused.transfer_history_refused' => 'The Git history contains a private Claude or Codex file, or the journal\'s folder, so it was not sent. Send the files without the history.',
    'refused.transfer_list_changed' => 'Your files changed. Check them again before you send.',
    'refused.transfer_not_ready' => 'The files cannot be sent right now. Check your files again.',
    'refused.transfer_nothing_chosen' => 'Choose at least one file, or close this window.',
    'refused.transfer_path_unknown' => ':path is not in the list. Choose a file from the list.',
    'refused.transfer_remote_unreachable' => 'Could not get the project from its repository. Make the repository public over HTTPS, or send all files.',
    'refused.transfer_server_changed' => 'The files on the server changed. Check them again before you send.',
    'refused.unknown_folder_work' => 'There is no such command.',
    'refused.worktree_not_removed' => 'This copy changed since the check. Look again before you delete it.',

    // ----------[ Storage Delete Dialog ]----------

    'storage_delete_dialog.checking' => 'Checking files…',
    'storage_delete_dialog.backup' => 'Backup',
    'storage_delete_dialog.branch_commits' => 'Commits only in this copy',
    'storage_delete_dialog.changed' => 'Changed files',
    'storage_delete_dialog.commits' => ':count commit|:count commits',
    'storage_delete_dialog.deleting' => 'Will be deleted when no agent is using it…',
    'storage_delete_dialog.files' => 'Files',
    'storage_delete_dialog.ignored' => 'Ignored files',
    'storage_delete_dialog.line' => 'Everything listed below will be deleted.',
    'storage_delete_dialog.new' => 'New files',
    'storage_delete_dialog.no_tested_backup' => 'No tested backup',
    'storage_delete_dialog.nothing_lost' => 'Nothing would be lost.',
    'storage_delete_dialog.reflog' => 'Commits outside any branch',
    'storage_delete_dialog.side' => 'Commits on other branches',
    'storage_delete_dialog.staged' => 'Staged files',
    'storage_delete_dialog.stash' => 'Stashed changes',
    'storage_delete_dialog.tested_backup' => 'Tested backup',
    'storage_delete_dialog.title' => 'Delete this copy?',

    // ----------[ Resource ]----------

    'resource.created_notice' => 'Project :number created',
    'resource.link_line_notice' => 'Link command ready for project :number · Run it in your folder',
    'resource.no_copy' => 'No copy yet',

    // ----------[ Running Storage Work ]----------

    'running_storage_work.line' => ':type running in project :number',

    // ----------[ Send Files Dialog ]----------

    'send_files_dialog.open' => 'Send files',

    // ----------[ Settings ]----------

    'settings.description.remakeable_volume_days' => 'Copies that can be recreated are deleted after this many days. Files with unsaved work are never deleted automatically.',
    'settings.label.remakeable_volume_days' => 'Keep copies for',
    'settings.unit.days' => 'days',

    // ----------[ Setup ]----------

    'setup.new_project_name' => 'New project',

    // ----------[ Setups ]----------

    'setups.folder_option.option.line' => 'Use an existing folder',
    'setups.folder_option.option.title' => 'On your machine',
    'setups.new_option.new_chat_label' => 'New project',
    'setups.new_option.option.line' => 'Start with an empty folder',
    'setups.new_option.option.title' => 'New project',

    // ----------[ Source ]----------

    'source.git' => 'Git',
    'source.line' => ':type · :location',
    'source.local' => 'Your machine',
    'source.server' => 'Server',

    // ----------[ Storage ]----------

    'storage.label.copy' => 'Separate copy',
    'storage.label.copy_on_branch' => 'Separate copy :branch',
    'storage.label.current' => 'Project files',
    'storage.label.earlier' => 'Earlier files, from :time',
    'storage.label.moved' => 'Files copied :time',
    'storage.label.restored' => 'Files restored :time',
    'storage.label.worktree' => 'Separate copy',

    // ----------[ Storage Job ]----------

    'storage_job.cut_off' => 'Interrupted by the server · Not finished',
    'storage_job.gave_up' => 'Stopped after it failed several times: :error',
    'storage_job.trying_again' => 'Server error · Trying again in a minute',

    // ----------[ Storage Operation Type ]----------

    'storage_operation_type.failed_label.backup' => 'Backup failed',
    'storage_operation_type.failed_label.copy' => 'Move failed',
    'storage_operation_type.failed_label.delete' => 'Delete failed',
    'storage_operation_type.failed_label.prepare' => 'Setup failed',
    'storage_operation_type.failed_label.restore' => 'Restore failed',
    'storage_operation_type.failed_label.transfer' => 'Transfer failed',
    'storage_operation_type.failed_label.unlink' => 'Unlink failed',

    // ----------[ Storage Status ]----------

    'storage_status.label.changed' => 'Folder was replaced',
    'storage_status.label.deleting' => 'Deleting',
    'storage_status.label.missing' => 'Folder missing',
    'storage_status.label.not_checked' => 'Not checked yet',
    'storage_status.label.ready' => 'Ready',
    'storage_status.label.refused' => 'Can\'t use this folder',
    'storage_status.label.unlinking' => 'Unlinking',
    'storage_status.label.waiting_for_access' => 'Waiting for server access',
    'storage_status.label.waiting_for_files' => 'Waiting for files',

    // ----------[ Storage Work Waiting ]----------

    'storage_work_waiting.for_running_work' => 'Waiting for the folder',
    'storage_work_waiting.for_volume' => 'Waiting for the folder',
    'storage_work_waiting.for_writer' => 'Waiting for :name to finish',

    // ----------[ Terminal Texts ]----------

    'terminal_texts.agents.allowed' => 'Agents may now work in :folder. Stop it with: journal agents stop',
    'terminal_texts.agents.building' => 'Building the image commands run in. This happens once.',
    'terminal_texts.agents.folder' => ':folder for :address, in the image :image',
    'terminal_texts.agents.folder_too_wide' => 'Agents cannot work in :folder. Link the folder of one project.',
    'terminal_texts.agents.journal_not_told' => 'Could not reach the journal. Agents have stopped running here.',
    'terminal_texts.agents.no_docker' => 'Docker is not responding. Start Docker and try again.',
    'terminal_texts.agents.no_image' => 'The image :image is not on this machine.',
    'terminal_texts.agents.no_service' => 'This machine has no systemd, which agents need to keep running. Agents cannot work here.',
    'terminal_texts.agents.no_terminal' => 'Run this in a terminal, so you can confirm.',
    'terminal_texts.agents.none' => 'Agents may not work in any folder here.',
    'terminal_texts.agents.not_allowed' => 'Agents may not work in :folder.',
    'terminal_texts.agents.not_started' => 'The service did not start. Try again.',
    'terminal_texts.agents.not_stopped' => 'Agents could not be stopped. Try again.',
    'terminal_texts.agents.refused' => 'The journal did not allow this. Link the folder again from its project page.',
    'terminal_texts.agents.stopped' => 'Agents no longer work in :folder.',
    'terminal_texts.agents.unsafe_address' => 'The journal at :address is not secure. Use an address with https.',
    'terminal_texts.agents.usage' => 'Usage: journal agents allow, status or stop.',
    'terminal_texts.stub.changed_address' => 'journal: :folder now points to a different journal than the one you linked, at :address. If you changed it yourself, link the folder again from its project page.',
    'terminal_texts.stub.not_connected' => 'journal: this folder is not linked to a journal; paste the link command from the Projects page here.',
    'terminal_texts.stub.not_linked' => 'journal: :server is not a server linked to this project.',
    'terminal_texts.stub.server_name' => 'journal: --server needs a linked server name.',
    'terminal_texts.stub.several_journals' => 'journal: this folder is linked to more than one journal; pass --server followed by its name.',
    'terminal_texts.stub.unknown_folder' => 'journal: :folder is linked to :address, but not by you on this machine. Run journal there in a terminal to look at it first.',
    'terminal_texts.tools.arrival_not_told' => 'Could not tell the journal that the files arrived.',
    'terminal_texts.tools.choice_not_taken' => 'The journal did not accept your choice. Preview again, then get the files.',
    'terminal_texts.tools.choose_preview_send_get' => 'Choose preview, send or get.',
    'terminal_texts.tools.choose_send_get' => 'Choose send or get.',
    'terminal_texts.tools.done' => 'Done. Replaced files are kept in :folder.',
    'terminal_texts.tools.files_not_downloaded' => 'The files could not be downloaded. Get them again.',
    'terminal_texts.tools.files_not_listed' => 'The files of this folder could not be listed.',
    'terminal_texts.tools.files_not_packed' => 'The journal could not package the files. Preview again, then get them.',
    'terminal_texts.tools.files_not_taken' => 'The journal did not accept the files. Preview again, then send them.',
    'terminal_texts.tools.history_heading' => 'History to send:',
    'terminal_texts.tools.history_holds_private_file' => 'The history contains a private Claude or Codex file, or the journal\'s folder. Send without --history.',
    'terminal_texts.tools.history_not_read' => 'The history could not be read. Send without --history, or try again.',
    'terminal_texts.tools.history_summary' => ':commits commits, :bytes bytes, checksum :digest',
    'terminal_texts.tools.journal_asked_for_file' => 'The journal asked for a file that is not in the list: :path',
    'terminal_texts.tools.journal_files_unlisted' => 'The journal could not list its own files. Try again.',
    'terminal_texts.tools.journal_still_listing_files' => 'The journal is still listing its files. Try again in a minute.',
    'terminal_texts.tools.journal_still_packing_files' => 'The journal is still packing the files. Try again in a minute.',
    'terminal_texts.tools.journal_still_writing_files' => 'The journal is still writing your files. Look at the project page in a minute.',
    'terminal_texts.tools.journal_unreached' => 'The journal could not be reached.',
    'terminal_texts.tools.left_alone' => 'Skipped, changed here since the preview: :path',
    'terminal_texts.tools.list_not_taken' => 'The journal did not accept the file list.',
    'terminal_texts.tools.not_done_changed' => 'Not finished: the files above changed here since the preview. Replaced files are kept in :folder. Preview again, then get.',
    'terminal_texts.tools.nothing_get' => 'Nothing to get.',
    'terminal_texts.tools.nothing_send' => 'Nothing to send.',
    'terminal_texts.tools.path_outside' => 'The journal sent a path outside this folder: :path',
    'terminal_texts.tools.sending_failed_journal_keeps' => 'Sending failed. The files in the journal did not change. Preview again, then send.',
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
    'transfer_dialog.line.failed' => 'Copy failed · Run this again in the project folder',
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
    'unknown_volume.delete' => 'Delete',
    'unknown_volume.deleted' => 'Deleted',
    'unknown_volume.label' => ':project: :files',
    'unknown_volume.line' => ':fault · created :made_on',

    // ----------[ Volume Content ]----------

    'volume_content.label.agent_files' => 'Files of an agent',
    'volume_content.label.backup_test' => 'Backup test',
    'volume_content.label.project_copy' => 'Copy of a project',
    'volume_content.label.project_docker' => 'Docker of a project',
    'volume_content.label.project_folder' => 'Folder of a project',
    'volume_content.label.temporary_files' => 'Temporary files',

    // ----------[ Volume Fault ]----------

    'volume_fault.label.agent_deleted' => 'Agent deleted · Review files before deleting',
    'volume_fault.label.left_after_work' => 'Work done · Deleted automatically later',
    'volume_fault.label.not_current' => 'Unsaved work · Review on the project page before deleting',
    'volume_fault.label.not_recorded' => 'No project uses it',
    'volume_fault.label.other_journal' => 'Made by another journal, or by an earlier install of this one',
    'volume_fault.label.other_labels' => 'Belongs to another project',

    // ----------[ Search ]----------

    'search.project' => 'Project',
];
