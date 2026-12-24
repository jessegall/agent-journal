<?php

declare(strict_types=1);

return [
    'current_project' => 'You work in the project :name, in :folder.',
    'machine_project' => 'You work in the project :name, in a folder on the user\'s computer. Use only folder_read, folder_write, folder_run, folder_result and folder_stop for it. Your own folder is another one, and holds nothing of the project.',
    'no_project' => 'You have no project now.',
    'other_project' => 'You also have the project :name, in :folder.',
    'projects_changed' => 'Your projects changed. Each has all its files in the folder it has now:',

    // ----------[ Refused ]----------

    'refused.no_checkout' => 'Choose a project with project_checkouts_create, then dispatch in your next turn.',
    'refused.unknown_folder_work' => 'Use the id folder_run gave you.',
];
