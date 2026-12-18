<?php

declare(strict_types=1);

use Domain\Autofill\AutofillDomain;
use Domain\Chat\ChatDomain;
use Domain\Comments\CommentsDomain;
use Domain\Delegation\DelegationDomain;
use Domain\Documents\DocumentsDomain;
use Domain\Instructions\InstructionsDomain;
use Domain\Integrations\IntegrationsDomain;
use Domain\Memory\MemoryDomain;
use Domain\Notifications\NotificationsDomain;
use Domain\Plans\PlansDomain;
use Domain\Profiles\ProfilesDomain;
use Domain\Projects\ProjectsDomain;
use Domain\Questions\QuestionsDomain;
use Domain\Reminders\RemindersDomain;
use Domain\Rules\RulesDomain;
use Domain\Scripts\ScriptsDomain;
use Domain\Skills\SkillsDomain;
use Domain\Tasks\TasksDomain;
use Domain\Terminals\TerminalsDomain;
use Domain\Toolkits\ToolkitsDomain;

return [

    /*
     * Where the journal was installed from: a computer that links a folder installs the journal's client from the same
     * repository and branch. The installer writes JOURNAL_REPOSITORY and JOURNAL_BRANCH.
     */
    'release' => [
        'repository' => env('JOURNAL_REPOSITORY', 'https://github.com/jessegall/agent-journal'),
        'branch' => env('JOURNAL_BRANCH', 'version-6'),
    ],

    /*
     * Whether the journal runs on a server, reached at the server's address: the installer writes JOURNAL_ON_SERVER=yes,
     * and there nothing offers the system bridge.
     */
    'on_server' => env('JOURNAL_ON_SERVER', 'no') === 'yes',

    /*
     * Whether the code runs with no database at all, as when the frontend's routes and types are written on the
     * machine; every listed domain then counts as on. Set by those commands alone with JOURNAL_WITHOUT_DATABASE=yes.
     */
    'without_database' => env('JOURNAL_WITHOUT_DATABASE', 'no') === 'yes',

    /*
     * The system bridge: a folder of the user's machine the installer shares with the journal, read only, so the
     * folder picker can show the machine's folders. The installer turns it on with JOURNAL_SYSTEM_BRIDGE=on.
     */
    'system_bridge' => [
        'enabled' => env('JOURNAL_SYSTEM_BRIDGE', 'off') === 'on',
        'host_folder' => env('JOURNAL_BRIDGE_FOLDER', ''),
        'mount' => '/srv/journal/host',
    ],

    /*
    |--------------------------------------------------------------------------
    | Domains
    |--------------------------------------------------------------------------
    |
    | The domains the journal runs, by their class, in the order they boot. A
    | domain not listed here does not exist for the journal; the app never
    | names one itself.
    |
    */

    'domains' => [
        ChatDomain::class,
        TasksDomain::class,
        PlansDomain::class,
        RulesDomain::class,
        NotificationsDomain::class,
        ProjectsDomain::class,
        IntegrationsDomain::class,
        CommentsDomain::class,
        RemindersDomain::class,
        SkillsDomain::class,
        InstructionsDomain::class,
        ProfilesDomain::class,
        ToolkitsDomain::class,
        DocumentsDomain::class,
        QuestionsDomain::class,
        MemoryDomain::class,
        ScriptsDomain::class,
        TerminalsDomain::class,
        AutofillDomain::class,
        DelegationDomain::class,
    ],

    'accounts' => [

        /*
        |--------------------------------------------------------------------------
        | Root
        |--------------------------------------------------------------------------
        |
        | The folder of the accounts volume, the same path in the app and in the
        | agent daemon: one folder per account, holding its provider's login.
        |
        */

        'root' => env('ACCOUNTS_ROOT', '/srv/journal/accounts'),

        /*
        |--------------------------------------------------------------------------
        | Driver stdio root
        |--------------------------------------------------------------------------
        |
        | The folder of the driver stdio volume, the same path in the app and in
        | the agent daemon, where a launched program's stdio is served on a socket.
        |
        */

        'driver_stdio_root' => env('DRIVER_STDIO_ROOT', '/srv/journal/driver-stdio'),
    ],

    'docker' => [

        /*
        |--------------------------------------------------------------------------
        | Socket
        |--------------------------------------------------------------------------
        |
        | The agent daemon's socket the journal starts agent containers through.
        |
        */

        'socket' => env('JOURNAL_DOCKER_SOCKET', '/run/agent-docker/docker.sock'),

        /*
        |--------------------------------------------------------------------------
        | Agent images
        |--------------------------------------------------------------------------
        |
        | The folder the recipes and build contexts of agent images are written in.
        |
        */

        'agent_images_root' => storage_path('app/agent-images'),

        /*
        |--------------------------------------------------------------------------
        | The journal's address for agents
        |--------------------------------------------------------------------------
        |
        | The app's fixed address on the agent daemon's network, which an agent's
        | container reaches the journal at as the host journal.
        |
        */

        'journal_address' => env('JOURNAL_DOCKER_JOURNAL_ADDRESS', '172.30.209.10'),
        'journal_origin' => env('JOURNAL_DOCKER_JOURNAL_ORIGIN', 'http://journal:54700'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Queue worker heartbeat
    |--------------------------------------------------------------------------
    |
    | The file a queue worker touches on every loop; the container's health check reads its age. None outside a
    | worker container.
    |
    */

    'worker_heartbeat' => env('JOURNAL_WORKER_HEARTBEAT'),

    /*
    |--------------------------------------------------------------------------
    | Turns
    |--------------------------------------------------------------------------
    |
    | How many turns run at once: the turn dispatcher starts a worker for one
    | turn at a time, never more than this many beside each other.
    |
    */

    'turns' => [
        'most' => (int) env('JOURNAL_TURN_WORKERS', 6),
    ],

    /*
     * The owner's sign-in the database seeder makes for a development journal; the setup page makes it otherwise.
     */
    /*
    | The connection the shell's calibrated segment shapes are read from: their own database, or in tests the test
    | database itself.
    */
    'shell' => [
        'connection' => env('SHELL_DB_CONNECTION', 'shell'),
    ],

    /*
    | An actor counts as offline once it gave no sign (a page request, a hook call, a tool call) for this many minutes;
    | an agent's container stops when its actor goes offline.
    */
    /*
    | The uploads volume, at the same path in the app, the workers and the agent daemon, and where an agent's container
    | finds the folders of it that it holds.
    */
    /*
    |--------------------------------------------------------------------------
    | Publishing
    |--------------------------------------------------------------------------
    |
    | Where the versions of the files each agent gets are written, at the same path in the app, the workers and the agents'
    | Docker, which mounts an agent's folder for its turns.
    |
    */

    'publishing' => [
        'root' => env('JOURNAL_PUBLISHING_ROOT', '/srv/journal/session-skills'),
    ],

    'request_log' => [
        'entries_limit' => 500,
    ],

    'uploads' => [
        'root' => env('JOURNAL_UPLOADS_ROOT', '/srv/journal/uploads'),
        'container_root' => '/uploads',
    ],

    'secrets' => [

        /*
        |--------------------------------------------------------------------------
        | Credentials container
        |--------------------------------------------------------------------------
        |
        | The app seals and opens secrets through the credentials container's Unix
        | socket. Only that container serves the operations, holds the sealing key
        | and keeps the sealed files in its folder.
        |
        */

        'socket' => env('INTEGRATION_CREDENTIAL_SOCKET', '/run/journal-credentials/credentials.sock'),
        'serves' => (bool) env('INTEGRATION_CREDENTIAL_SERVICE', false),
        'key' => env('INTEGRATION_CREDENTIALS_KEY'),
        'folder' => env('INTEGRATION_CREDENTIALS_FOLDER', '/srv/journal/credentials'),
    ],

    'integrations' => [

        /*
        |--------------------------------------------------------------------------
        | Projects root
        |--------------------------------------------------------------------------
        |
        | The folder, on the agent daemon's machine, a repository is cloned into:
        | one folder for each owner and name.
        |
        */

        'projects_root' => env('INTEGRATIONS_PROJECTS_ROOT', '/srv/journal/projects'),
    ],

    'projects' => [

        /*
        |--------------------------------------------------------------------------
        | Projects folder
        |--------------------------------------------------------------------------
        |
        | The installation's projects folder on the user's machine, where the link
        | script copies a linked project; the agents' Docker mounts it. None when
        | the installation names no such folder.
        |
        */

        'host_folder' => env('JOURNAL_PROJECTS_FOLDER'),

        /*
        |--------------------------------------------------------------------------
        | Host folders
        |--------------------------------------------------------------------------
        |
        | Whether a project may use a folder of the server. An installation whose
        | agents reach projects only through volumes, such as one on a cluster,
        | turns it off, and every folder a project is given is refused.
        |
        */

        'host_folders' => env('JOURNAL_HOST_FOLDERS', 'yes') === 'yes',

        /*
        |--------------------------------------------------------------------------
        | Project Docker store
        |--------------------------------------------------------------------------
        |
        | Where each project folder's own Docker keeps its images, volumes and
        | socket, inside the agents' Docker. One subfolder per store.
        |
        */

        'docker_root' => '/srv/journal/project-docker',

        /*
        |--------------------------------------------------------------------------
        | Backups folder
        |--------------------------------------------------------------------------
        |
        | Where the agents' Docker keeps the projects' encrypted backups: the
        | installation's backups/projects folder, or the folder JOURNAL_BACKUPS_FOLDER
        | names on another disk, mounted at this path.
        |
        */

        'backups_folder' => '/srv/journal/backups/projects',

        /*
        |--------------------------------------------------------------------------
        | Room a new volume keeps
        |--------------------------------------------------------------------------
        |
        | The bytes the disk of the agents' volumes must have free, beyond what
        | running work keeps, before the journal makes a volume for a project.
        |
        */

        'volume_bytes' => (int) env('JOURNAL_PROJECT_VOLUME_BYTES', 1024 ** 3),
    ],

    'web' => [

        /*
        |--------------------------------------------------------------------------
        | Local sign-in
        |--------------------------------------------------------------------------
        |
        | The email and password the sign-in form is filled with in the local
        | environment, so a developer signs in with Enter. Never used elsewhere.
        |
        */

        'local_sign_in' => [
            'name' => env('LOCAL_SIGN_IN_NAME', 'Owner'),
            'email' => env('LOCAL_SIGN_IN_EMAIL', ''),
            'password' => env('LOCAL_SIGN_IN_PASSWORD', ''),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Updates
    |--------------------------------------------------------------------------
    |
    | The folder the journal shares with the host updater (scripts/updater.sh):
    | whether it updates by itself, and its requests for an update.
    |
    */

    'updates' => [
        'folder' => env('JOURNAL_UPDATES_FOLDER', storage_path('installation/updates')),
        'hand_over_file' => storage_path('framework/handed-over'),
    ],

];
