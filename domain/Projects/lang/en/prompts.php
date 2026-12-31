<?php

declare(strict_types=1);

return [
    // ----------[ Current Project ]----------

    'current_project' => 'You work in the project :name, in :folder.',

    // ----------[ Docker Not Started ]----------

    'docker_not_started' => 'The Docker of this project did not start. :reason. Run the command again in a minute, or ask your user to look at the project, under Docker.',

    // ----------[ Docker Start Unanswered ]----------

    'docker_start_unanswered' => 'It was started and does not answer yet',

    // ----------[ Machine Project ]----------

    'machine_project' => 'You work in the project :name, in a folder on the user\'s machine. Use only folder_read, folder_write, folder_run, folder_result and folder_stop for it. Your own folder is another one, and holds nothing of the project.',

    // ----------[ No Project ]----------

    'no_project' => 'You have no project now.',

    // ----------[ Other Project ]----------

    'other_project' => 'You also have the project :name, in :folder.',

    // ----------[ Projects Changed ]----------

    'projects_changed' => 'Your projects changed. Each has all its files in the folder it has now:',

    // ----------[ Refused ]----------

    'refused.host_folders_for_agents' => 'Folders on this server cannot be used. Leave folder out: set startsRepository to true for a new repository, or give a remote to clone.',
    'refused.no_checkout' => 'Choose a project with project_checkouts_create, then dispatch in your next turn.',
    'refused.unknown_folder_work' => 'Use the id folder_run gave you.',

    // ----------[ Remote Unread ]----------

    'remote_unread' => 'The repository of :name could not be read when you got its files, so its newest commits may be missing. Say so to whoever gave you the work before you build on it.',

    // ----------[ Worked Project ]----------

    'worked_project' => 'You work in the project :name (project::id), in the folder you were started in.',
];
