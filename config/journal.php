<?php

declare(strict_types=1);

use App\Drivers\Claude\ClaudeDriver;
use App\Drivers\Codex\CodexDriver;
use App\Drivers\Scenario\ScenarioDriver;
use App\Drivers\Terminal\TerminalClaudeDriver;
use App\Drivers\Terminal\TerminalCodexDriver;
use App\Sessions\States\ProfileState;
use App\States\MessageRootState;
use App\States\ProjectRootState;
use App\States\RootState;
use App\States\ToolWorkRootState;
use App\States\TurnState;

$tunnels = env('SHARING_TUNNELS_DIR', storage_path('sharing'));

return [
    'sessions' => [
        /*
        |--------------------------------------------------------------------------
        | Base States
        |--------------------------------------------------------------------------
        |
        | These states are held by every session for its whole life, listed from
        | the bottom up. The root state must come first. Each entry may be a
        | state class or the reference class that builds it for a session.
        |
        */

        'base_states' => [
            RootState::class,
            ProfileState::class,
            TurnState::class,
            MessageRootState::class,
            ProjectRootState::class,
            ToolWorkRootState::class,
        ],

    ],

    'access' => [
        /*
        |--------------------------------------------------------------------------
        | Owner Email
        |--------------------------------------------------------------------------
        |
        | The email address of the one user (users table) who may use the journal.
        | Unset means nobody may; the first account or a registration grants
        | nothing. Locally, `php artisan db:seed` creates owner@journal.local.
        |
        */

        'owner_email' => env('JOURNAL_OWNER_EMAIL'),
    ],

    'accounts' => [
        /*
        |--------------------------------------------------------------------------
        | Root
        |--------------------------------------------------------------------------
        |
        | The folder of the accounts volume, the same path in the app and in the
        | agent daemon: one folder per account, holding the login file its
        | driver's program reads, mounted read-only into the account's agents.
        |
        */

        'root' => env('ACCOUNTS_ROOT', '/srv/journal/accounts'),

        /*
        |--------------------------------------------------------------------------
        | The agents' user on the volume
        |--------------------------------------------------------------------------
        |
        | Who the agents' user 10001 is on the accounts volume. Left empty, a
        | short probe container of the agent daemon finds it once (a rootless
        | Docker shifts it, to 110000 for one), and the journal keeps it.
        |
        */

        'agent_user' => env('AGENT_USER'),

        /*
        |--------------------------------------------------------------------------
        | Session Skills Root
        |--------------------------------------------------------------------------
        |
        | The folder of the session skills volume, the same path in the app and in
        | the agent daemon: one folder per session, holding the skills it was
        | handed, mounted read-only where its driver reads skills.
        |
        */

        'session_skills_root' => env('SESSION_SKILLS_ROOT', '/srv/journal/session-skills'),
    ],

    'actors' => [
        /*
        |--------------------------------------------------------------------------
        | Presence Seconds
        |--------------------------------------------------------------------------
        |
        | How long a heartbeat keeps an actor present, in seconds. It is also how
        | long an agent session may send no beat before it is silent. A beat
        | counts while database now is strictly less than the beat plus this
        | window.
        |
        */

        'presence_seconds' => (int) env('ACTOR_PRESENCE_SECONDS', 120),

        /*
        |--------------------------------------------------------------------------
        | Heartbeat Seconds
        |--------------------------------------------------------------------------
        |
        | How often a healthy sender beats, in seconds; never more than 60, so a
        | beat always lands inside the window.
        |
        */

        'heartbeat_seconds' => 30,

        /*
        |--------------------------------------------------------------------------
        | Signed Call Refresh Seconds
        |--------------------------------------------------------------------------
        |
        | How old an agent session's stored beat must be before a signed call of
        | that agent records a new one, in seconds, so a busy agent stays present
        | without a write on every request.
        |
        */

        'signed_call_refresh_seconds' => 15,
    ],

    'agents' => [
        /*
        |--------------------------------------------------------------------------
        | Agent Image
        |--------------------------------------------------------------------------
        |
        | The agent image a server's session containers run, by its digest; the
        | same variable compose pins it with.
        |
        */

        'agent_image' => (string) env('AGENT_IMAGE', ''),

        /*
        | The journal's address on the installation's private network, where the contained agent host enrolls; a start
        | token may travel to it without HTTPS, as to this machine.
        */
        'private_journal_url' => (string) env('AGENTS_JOURNAL_URL', 'http://app:54706'),

        /*
        | The dispatcher that starts each due turn in a child process: the most turns it starts at once, how long one
        | start may take before its child is killed, and how long it rests when nothing is due.
        */
        'dispatcher' => [
            'most_starting' => (int) env('DISPATCHER_MOST_STARTING', 16),
            'start_limit_seconds' => (int) env('DISPATCHER_START_LIMIT_SECONDS', 120),
            'rest_milliseconds' => (int) env('DISPATCHER_REST_MILLISECONDS', 100),
        ],
    ],

    'engine' => [
        /*
        |--------------------------------------------------------------------------
        | Connection
        |--------------------------------------------------------------------------
        |
        | The database connection the engine holds its lock on and writes through;
        | see config/database.php.
        |
        */

        'connection' => 'engine',

        /*
        |--------------------------------------------------------------------------
        | Lock Key
        |--------------------------------------------------------------------------
        |
        | The PostgreSQL advisory lock key that makes one engine process the owner
        | for this installation.
        |
        */

        'lock_key' => (int) env('ENGINE_LOCK_KEY', 7_350_013_581_206),

        /*
        |--------------------------------------------------------------------------
        | Pass Budget Milliseconds
        |--------------------------------------------------------------------------
        |
        | How long one engine pass may run, in milliseconds. A provisional limit,
        | to be measured.
        |
        */

        'pass_budget_ms' => 800,

        /*
        |--------------------------------------------------------------------------
        | Command Budget Milliseconds
        |--------------------------------------------------------------------------
        |
        | How long one command of a pass may run, in milliseconds. A provisional
        | limit, to be measured.
        |
        */

        'command_budget_ms' => 250,

        /*
        |--------------------------------------------------------------------------
        | Batch Size
        |--------------------------------------------------------------------------
        |
        | How many ticking frames one pass restores at most. A provisional limit,
        | to be measured.
        |
        */

        'batch_size' => 100,

        /*
        |--------------------------------------------------------------------------
        | Loop Timeout Seconds
        |--------------------------------------------------------------------------
        |
        | After how many seconds the process alarm ends a pass that hangs. A
        | provisional limit, to be measured.
        |
        */

        'loop_timeout_seconds' => 10,

        /*
        |--------------------------------------------------------------------------
        | Auto Assignments
        |--------------------------------------------------------------------------
        |
        | Filling auto-assignments: how often the engine considers them, how many
        | enabled facts one pass reads and how many it claims for, the most time
        | one pass spends on them (a slice of the pass, at most max_slice_ms and
        | at most slice_share of it), and the most ids one ordered pool may list.
        |
        */

        'auto_assignments' => [
            'interval_seconds' => 5,
            'facts_per_pass' => 20,
            'claims_per_pass' => 5,
            'max_slice_ms' => 100,
            'slice_share' => 0.2,
            'ordered_ids_max' => 1000,
        ],
    ],

    'request_log' => [
        /*
        | How many of the newest requests the rolling request log keeps, and the most characters of a request's or
        | response's body it stores; a longer body is cut and marked as cut.
        */
        'limit' => (int) env('REQUEST_LOG_LIMIT', 1000),
        'body_character_limit' => (int) env('REQUEST_LOG_BODY_CHARACTER_LIMIT', 16384),
    ],

    'files' => [
        /*
        |--------------------------------------------------------------------------
        | Root folders
        |--------------------------------------------------------------------------
        |
        | The folder on the host of each root folder the file funnel may touch. The
        | private root folders of accounts and sharing keep their one setting where their own
        | areas read it (accounts.root, sharing.secrets_dir, sharing.tunnels_dir),
        | as process-output keeps its disk's root.
        |
        */

        'root_folders' => [
            'project' => base_path(),
            'temporary' => sys_get_temp_dir(),
            'uploads' => storage_path('app/uploads'),
        ],

        /*
        |--------------------------------------------------------------------------
        | Cached Bytes
        |--------------------------------------------------------------------------
        |
        | The most bytes of file contents kept for repeated reads in one process,
        | and the largest file kept.
        |
        */

        'cached_bytes' => 32 * 1024 * 1024,
        'largest_cached_file' => 1024 * 1024,
    ],

    /*
    |--------------------------------------------------------------------------
    | Drivers
    |--------------------------------------------------------------------------
    |
    | The drivers the journal has: each a class of app/Drivers implementing
    | AgentDriver. Accounts and agents name a driver by its key.
    |
    */

    'drivers' => [
        ClaudeDriver::class,
        CodexDriver::class,
        ...(env('JOURNAL_SCENARIO_DRIVER', env('APP_ENV') === 'local') ? [ScenarioDriver::class] : []),
    ],

    /*
    |--------------------------------------------------------------------------
    | Terminal drivers
    |--------------------------------------------------------------------------
    |
    | The drivers the owner runs in a terminal on a host machine:
    | each a class of app/Drivers/Terminal implementing TerminalDriver.
    |
    */

    'terminal_drivers' => [
        TerminalClaudeDriver::class,
        TerminalCodexDriver::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | What the updater observes
    |--------------------------------------------------------------------------
    |
    | The updater runs beside the journal and sees the machine's Docker: each round its
    | repair pass writes every service's state, and the update writes each service's
    | last log lines, for the Services page.
    |
    */

    'installation' => [
        'journal_name' => env('JOURNAL_NAME', 'Journal'),
        'faults' => 'storage/installation/faults.json',
        'update' => 'storage/installation/update.json',
        // The request the updater reads to reset the installation as new; nothing else writes this file.
        'factory_reset' => 'storage/installation/factory-reset-requested',
        'service_logs' => 'storage/installation/service-logs',
    ],

    'docker' => [
        /*
        |--------------------------------------------------------------------------
        | Docker
        |--------------------------------------------------------------------------
        |
        | The socket of the Docker daemon the journal starts agents' containers on.
        |
        */

        'socket' => env('JOURNAL_DOCKER_SOCKET', '/run/agent-docker/docker.sock'),

        /*
        |--------------------------------------------------------------------------
        | Agent images
        |--------------------------------------------------------------------------
        |
        | The base Dockerfile of every agent image, with its driver marker line;
        | each image's build folder is written to the temporary place.
        |
        */

        'agent_base' => base_path('app/Drivers/resources/Dockerfile'),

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

    ],

    'hooks' => [
        /*
        |--------------------------------------------------------------------------
        | Retry Seconds
        |--------------------------------------------------------------------------
        |
        | How long after an agent issued a hook call a retry of it is still
        | accepted, in seconds. Doc 3 caps it at five minutes.
        |
        */

        'retry_seconds' => (int) env('HOOK_RETRY_SECONDS', 300),

        /*
        |--------------------------------------------------------------------------
        | Hook Call Days
        |--------------------------------------------------------------------------
        |
        | How long an answered hook call is kept, in days; it must be longer than
        | the retry window.
        |
        */

        'hook_call_days' => (int) env('HOOK_CALL_DAYS', 7),

        /*
        |--------------------------------------------------------------------------
        | Closed Stack Days
        |--------------------------------------------------------------------------
        |
        | How long a closed stack is kept, in days. Active stacks and stacks held
        | for an investigation are never pruned.
        |
        */

        'closed_stack_days' => (int) env('HOOK_CLOSED_STACK_DAYS', 30),

        /*
        |--------------------------------------------------------------------------
        | Answer Budget
        |--------------------------------------------------------------------------
        |
        | How many tool uses an agent may make after it was shown a message
        | before it must answer it.
        |
        */

        'answer_budget' => (int) env('HOOK_ANSWER_BUDGET', 5),

        /*
        |--------------------------------------------------------------------------
        | Operation Deadline Milliseconds
        |--------------------------------------------------------------------------
        |
        | How long one stack operation outside a hook may take.
        |
        */

        'operation_deadline_milliseconds' => (int) env('HOOK_OPERATION_DEADLINE_MILLISECONDS', 5000),

        /*
        |--------------------------------------------------------------------------
        | Context Budget Characters
        |--------------------------------------------------------------------------
        |
        | How many characters of reminders beyond the required ones a start,
        | clear, resume or compaction may carry.
        |
        */

        'context_budget_characters' => (int) env('HOOK_CONTEXT_BUDGET_CHARACTERS', 8000),
    ],

    'operations' => [
        /*
        |--------------------------------------------------------------------------
        | Names
        |--------------------------------------------------------------------------
        |
        | The operation names trusted owners declare, which a profile may grant,
        | remove or deny by name. A profile proposal cannot add to this list.
        |
        */

        'names' => [
            'shell:git.push',
            'shell:journal-check.cleanup',
            'tool:journal.web_read',
            'workspace.status',
            'script.run-evidence',
        ],
    ],

    'pipelines' => [
        /*
        |--------------------------------------------------------------------------
        | Middleware
        |--------------------------------------------------------------------------
        |
        | Pipes that run around a pipeline, before its own steps, keyed by the
        | pipeline class. Each takes the context or the carried value and $next,
        | and returns the pipeline's output.
        |
        */

        'middleware' => [
            // AnswerHookPipeline::class => [
            //     TimeAnswers::class,
            // ],
        ],
    ],

    'processes' => [
        /*
        |--------------------------------------------------------------------------
        | Runner
        |--------------------------------------------------------------------------
        |
        | Whether this host may run admitted command lines under the supervisor.
        | On unless a host is switched off; while off, every start refuses with
        | runner-unavailable and nothing spawns.
        |
        */

        'runner' => (bool) env('JOURNAL_PROCESS_RUNNER', true),

        'minimum_free_bytes' => (int) env('JOURNAL_PROCESS_MINIMUM_FREE_BYTES', 104_857_600),

        /*
        | How many seconds an agent waits on a timed command before its run goes on with a numbered output: 1 to 300.
        | An admission keeps the value it was admitted with; a change reaches only later admissions.
        */

        'foreground_seconds' => (int) env('JOURNAL_PROCESS_FOREGROUND_SECONDS', 10),

        /*
        |--------------------------------------------------------------------------
        | Project Key
        |--------------------------------------------------------------------------
        |
        | The key and label projects:local-provision gives the installation's own
        | project when it makes it; the project row, not this setting, owns what
        | is stored under it.
        |
        */

        'project_key' => (string) env('JOURNAL_PROJECT_KEY', env('APP_NAME', 'journal')),

        'project_label' => (string) env('JOURNAL_PROJECT_LABEL', env('APP_NAME', 'Journal')),

        /*
        |--------------------------------------------------------------------------
        | Local Execution
        |--------------------------------------------------------------------------
        |
        | Whether this installation runs agents itself, so it needs a local
        | project, its Main environment and the owner's grants on it; off,
        | projects:local-provision makes nothing and the installation still opens.
        |
        */

        'local_execution' => (bool) env('JOURNAL_LOCAL_EXECUTION', true),
    ],

    'profiles' => [
        /*
        |--------------------------------------------------------------------------
        | Revision
        |--------------------------------------------------------------------------
        |
        | A proposal of the project's profiles, in the shape doc 14 section 63
        | describes. It is not live authority: an owner activates it with php
        | artisan profile:activate, which validates it whole and appends one
        | revision per profile. A profile's tier (1 simplest, 2 general, 3
        | complex, 4 exceptional) names its default model in each driver family,
        | and preferred_driver the driver a start preselects; every driver and
        | model can still be chosen.
        |
        */

        'revision' => 1,

        'base_overrides' => [],

        'profiles' => [],
    ],

    'reads' => [
        /*
        |--------------------------------------------------------------------------
        | Page Size
        |--------------------------------------------------------------------------
        |
        | The rows a list page shows unasked, the largest page a list may ask for,
        | and the keys one batch reads at once.
        |
        */

        'default_limit' => 50,

        'page_max' => 100,
    ],

    'integrations' => [
        /*
        |--------------------------------------------------------------------------
        | Credentials Dir
        |--------------------------------------------------------------------------
        |
        | Where the sealed credentials of connected accounts such as GitHub live:
        | the credential service's own volume, which no other container mounts,
        | each file encrypted with a key only that service holds.
        |
        */

        'credentials_dir' => env('INTEGRATION_CREDENTIALS_DIR', '/srv/journal/credentials'),

        /*
        |--------------------------------------------------------------------------
        | Credential Service
        |--------------------------------------------------------------------------
        |
        | The one service that holds the sealed credentials and their key. The
        | app reaches it on a Unix socket in a volume only the app containers
        | share; 'serves' is on only in that service, which then answers the
        | credential operations and nothing else asks it for a token.
        |
        */

        'credential_service' => [
            'socket' => env('INTEGRATION_CREDENTIAL_SOCKET', '/run/journal-credentials/credentials.sock'),
            'serves' => (bool) env('INTEGRATION_CREDENTIAL_SERVICE', false),
        ],

        /*
        |--------------------------------------------------------------------------
        | Credentials Key
        |--------------------------------------------------------------------------
        |
        | The key the sealed credentials are encrypted with: 32 random bytes in
        | base64 that the installer writes, apart from the application key, so
        | the application key alone never opens a credential.
        |
        */

        'credentials_key' => env('INTEGRATION_CREDENTIALS_KEY'),
    ],

    'sharing' => [
        /*
        |--------------------------------------------------------------------------
        | Tunnels Dir
        |--------------------------------------------------------------------------
        |
        | The folder that holds every gateway's configuration folder: the root of
        | the file funnel's private place sharing-tunnels, so a gateway's folder
        | must lie inside it.
        |
        */

        'tunnels_dir' => $tunnels,

        /*
        |--------------------------------------------------------------------------
        | Rate Limit Store
        |--------------------------------------------------------------------------
        |
        | The cache store the public listener counts its rate limits in; Redis, so
        | every listener process shares them.
        |
        */

        'rate_limit_store' => env('SHARING_RATE_LIMIT_STORE', 'redis'),

        /*
        |--------------------------------------------------------------------------
        | Tunler
        |--------------------------------------------------------------------------
        |
        | The Tunler gateway: its pinned program, the configuration folder kept
        | for the journal alone (never a user's home), and the subdomain it opens,
        | the setting version 5 named journal.tunnels.tunler.subdomain.
        |
        */

        'tunler' => [
            'binary' => env('SHARING_TUNLER_BINARY', '/opt/sharing/bin/tunler'),
            'config_dir' => env('SHARING_TUNLER_CONFIG_DIR', "{$tunnels}/tunler"),
            'subdomain' => env('SHARING_TUNLER_SUBDOMAIN'),
        ],

        /*
        |--------------------------------------------------------------------------
        | Ngrok
        |--------------------------------------------------------------------------
        |
        | The ngrok gateway: its pinned program, the journal's own configuration
        | folder and the loopback port of its control API.
        |
        */

        'ngrok' => [
            'binary' => env('SHARING_NGROK_BINARY', '/opt/sharing/bin/ngrok'),
            'config_dir' => env('SHARING_NGROK_CONFIG_DIR', "{$tunnels}/ngrok"),
            'control_port' => (int) env('SHARING_NGROK_CONTROL_PORT', 4041),
        ],

        /*
        |--------------------------------------------------------------------------
        | Secrets Dir
        |--------------------------------------------------------------------------
        |
        | The gateways' secrets, one file per secret reference, readable by the
        | share service alone.
        |
        */

        'secrets_dir' => env('SHARING_SECRETS_DIR', storage_path('sharing/secrets')),

        /*
        |--------------------------------------------------------------------------
        | Listener
        |--------------------------------------------------------------------------
        |
        | The share-only listener: it serves public share links and nothing else,
        | on loopback inside its container, on its own port. Gateways forward only
        | there.
        |
        */

        'listener' => [
            'host' => '127.0.0.1',
            'port' => (int) env('SHARING_LISTENER_PORT', 8090),
        ],

        /*
        |--------------------------------------------------------------------------
        | Timers
        |--------------------------------------------------------------------------
        |
        | How often the sharing supervisor checks the gateways' health, expires
        | shares and prunes the audit, in seconds.
        |
        */

        'timers' => [
            'health_seconds' => 15,
            'expiry_seconds' => 60,
            'audit_prune_seconds' => 86_400,
        ],
    ],

    'web' => [
        /*
        |--------------------------------------------------------------------------
        | Local Sign in
        |--------------------------------------------------------------------------
        |
        | The sign-in form's starting values in local development only, so opening
        | the journal in Docker needs only Enter. Leave both empty outside local
        | development; they are never used in any other environment.
        |
        */

        'local_sign_in' => [
            'email' => env('LOCAL_SIGN_IN_EMAIL', ''),
            'password' => env('LOCAL_SIGN_IN_PASSWORD', ''),
        ],
    ],

];
