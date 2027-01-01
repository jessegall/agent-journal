<?php

declare(strict_types=1);

use Domain\Artifacts\ArtifactsDomain;
use Domain\Autofill\AutofillDomain;
use Domain\Automation\AutomationDomain;
use Domain\Books\BooksDomain;
use Domain\Chat\ChatDomain;
use Domain\Code\CodeDomain;
use Domain\Comments\CommentsDomain;
use Domain\Delegation\DelegationDomain;
use Domain\Demos\DemosDomain;
use Domain\Documents\DocumentsDomain;
use Domain\Instructions\InstructionsDomain;
use Domain\Integrations\IntegrationsDomain;
use Domain\JournalLinks\JournalLinksDomain;
use Domain\Machines\MachinesDomain;
use Domain\Memory\MemoryDomain;
use Domain\Metrics\MetricsDomain;
use Domain\Notes\NotesDomain;
use Domain\Notifications\NotificationsDomain;
use Domain\Plans\PlansDomain;
use Domain\Plugins\PluginsDomain;
use Domain\Profiles\ProfilesDomain;
use Domain\Projects\ProjectsDomain;
use Domain\Questions\QuestionsDomain;
use Domain\Screenshots\ScreenshotsDomain;
use Domain\Scripts\ScriptsDomain;
use Domain\Secrets\SecretsDomain;
use Domain\Skills\SkillsDomain;
use Domain\Tags\TagsDomain;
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

    // Where the dumps of the database an update makes are seen, read only.
    'database_dumps_folder' => '/srv/journal/dumps',

    // When the web server started, in seconds, which the script that starts it sets.
    'started_at' => (int) env('JOURNAL_STARTED_AT', 0),

    /*
     * From how many milliseconds on a query is slow: each new kind of it is written in the system log once a day, and
     * agents that work on the code of the journal are told. JOURNAL_SLOW_QUERY_MILLISECONDS=0 reports none.
     */
    'slow_query_milliseconds' => (int) env('JOURNAL_SLOW_QUERY_MILLISECONDS', 100),

    /*
     * The folder in which the system tells about itself: how much memory and how many processors the machine has.
     */
    'machine_folder' => env('JOURNAL_MACHINE_FOLDER', '/proc'),

    /*
     * The folder in the home of a computer that holds the copies of projects, each at <branch>/<project>. The terminal's
     * scripts get it from php artisan terminal:files. Copies of agents at work stand there, so moving it leaves those.
     */
    'copies_folder' => '.local/share/journal/worktrees',

    /*
     * The code in the address a server's installer prints, without which nobody makes the first account; empty on your own
     * machine, where nothing asks for it. The installer writes JOURNAL_SETUP_CODE.
     */
    'setup_code' => env('JOURNAL_SETUP_CODE'),

    /*
     * Whether the code runs with no database at all, as when the frontend's routes and types are written on the
     * machine; every listed domain then counts as on. Set by those commands alone with JOURNAL_WITHOUT_DATABASE=yes.
     */
    'without_database' => env('JOURNAL_WITHOUT_DATABASE', 'no') === 'yes',

    /*
     * The extensions the journal starts without: their package names with commas between them, or all.
     */
    'extensions_off' => env('JOURNAL_EXTENSIONS_OFF', ''),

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
        NotesDomain::class,
        MetricsDomain::class,
        ScreenshotsDomain::class,
        DemosDomain::class,
        TagsDomain::class,
        SecretsDomain::class,
        NotificationsDomain::class,
        ProjectsDomain::class,
        IntegrationsDomain::class,
        CommentsDomain::class,
        AutomationDomain::class,
        SkillsDomain::class,
        InstructionsDomain::class,
        ProfilesDomain::class,
        ToolkitsDomain::class,
        DocumentsDomain::class,
        ArtifactsDomain::class,
        BooksDomain::class,
        CodeDomain::class,
        QuestionsDomain::class,
        MemoryDomain::class,
        ScriptsDomain::class,
        MachinesDomain::class,
        TerminalsDomain::class,
        AutofillDomain::class,
        DelegationDomain::class,
        PluginsDomain::class,
        JournalLinksDomain::class,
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
        | the agent daemon, where a launched driver's stdio is served on a socket.
        |
        */

        'driver_stdio_root' => env('DRIVER_STDIO_ROOT', '/srv/journal/driver-stdio'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Hooks
    |--------------------------------------------------------------------------
    |
    | Where the program that answers the hooks around the tools of agents
    | (rust/hooks) is reached by the other services of the journal.
    |
    */

    'connection_service' => [
        'address' => env('JOURNAL_CONNECTIONS_ADDRESS', 'http://connections:54714'),
        'secrets' => env('JOURNAL_CONNECTIONS_SECRETS', '/run/connections'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Guests
    |--------------------------------------------------------------------------
    |
    | The number of the guest program this release runs, which alone is leased
    | the address guests reach the journal at.
    |
    */

    'guests' => [
        'build' => env('JOURNAL_ARTIFACT_VIEWER_BUILD', 'compose-fixture'),
    ],

    'hooks' => [
        'address' => env('JOURNAL_HOOKS_ADDRESS', 'http://hooks:54711'),
        'workers' => (int) env('JOURNAL_HOOK_WORKERS', 0),

        // Whether the program for hooks answers new runs by itself also while it has no card that holds. Turn it off
        // while a copy of that program still runs that does not read the newest form of a card.
        'guards_runs' => (bool) env('JOURNAL_GUARDED_RUNS', true),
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
    | Signals of agents' commands
    |--------------------------------------------------------------------------
    |
    | The small Redis agents' commands add their signals to, the list they
    | stand in, and the user that reads and removes them with the password in
    | a file only its listener reads (.docker/signals/start.sh).
    |
    */

    'signals' => [
        'host' => env('JOURNAL_SIGNALS_HOST', 'web'),
        'port' => 6379,
        'user' => 'journal',
        'password_file' => '/run/journal-signals/password',
        'stream' => 'signals',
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
    | Journal Engine
    |--------------------------------------------------------------------------
    |
    | The database connection on which the engine listens and publishes, for
    | itself alone.
    |
    */

    'engine' => ['connection' => env('JOURNAL_ENGINE_CONNECTION', 'engine')],

    /*
    |--------------------------------------------------------------------------
    | Turns
    |--------------------------------------------------------------------------
    |
    | How many turns run at once: the turn dispatcher starts a worker for one
    | turn at a time, never more than this many beside each other. Zero leaves
    | it to the size of the machine; a number in the settings wins over both.
    |
    */

    'turns' => ['most' => (int) env('JOURNAL_TURN_WORKERS', 0)],

    /*
     * The owner's sign-in the database seeder makes for a development journal; the setup page makes it otherwise.
     */
    /*
    | The connection the shell's calibrated segment shapes are read from: their own database, or in tests the test
    | database itself.
    */
    'shell' => ['connection' => env('SHELL_DB_CONNECTION', 'shell')],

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

    'publishing' => ['root' => env('JOURNAL_PUBLISHING_ROOT', '/srv/journal/session-skills')],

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
    | the journal writes its requests in requests and reads what the updater
    | reports in reports.
    |
    */

    'updates' => [
        'folder' => env('JOURNAL_UPDATES_FOLDER', storage_path('installation')),
        'hand_over_file' => env('JOURNAL_UPDATE_HAND_OVER_FILE') ?: storage_path('framework/handed-over'),
        // Half of the four workers of the app may wait for Redis, so it goes on serving the other requests.
        'waiting_folder' => storage_path('framework/waiting'),
        'waiting_limit' => 2,
        // Whether a script on this one machine takes requests from the journal; a cluster has none.
        'host_updater' => env('JOURNAL_HOST_UPDATER', 'yes') === 'yes',
    ],

    /*
     * The address the journal's front door answers at once on, inside the network of its own services: the journal calls
     * it to see that it still answers.
     */
    'front_door' => env('JOURNAL_FRONT_DOOR', 'http://web:54700/up'),

    // Shared by the HTTP server and the workers that queue work for a driver.
    'driver_work_signals' => storage_path('app/process-output/terminal-work'),

    /*
    |--------------------------------------------------------------------------
    | Development
    |--------------------------------------------------------------------------
    |
    | Whether the development stack restarts its services on each change of
    | the code: off unless JOURNAL_HOT_RELOAD=yes, as an agent may work in it.
    | The Developer section of the settings changes it while the journal runs.
    | The source folder is the checkout the services take the code from, and
    | empty when they take the project's own files (.docker/dev/run-from.sh).
    |
    */

    'developer' => [
        'hot_reload' => env('JOURNAL_HOT_RELOAD', 'no') === 'yes',
        'source_folder' => (string) env('JOURNAL_SOURCE_FOLDER', ''),
    ],

    /*
    |--------------------------------------------------------------------------
    | Viewer build
    |--------------------------------------------------------------------------
    |
    | The number of the viewer of shared pages that runs beside this journal.
    | A lease names it, so a viewer of another build reads nothing.
    |
    */

    'viewer_build' => env('JOURNAL_ARTIFACT_VIEWER_BUILD', 'compose-fixture'),

];
