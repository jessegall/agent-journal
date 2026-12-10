<?php

declare(strict_types=1);

use Domain\Actors\ActorsDomain;
use Domain\Agents\AgentsDomain;
use Domain\Chat\ChatDomain;
use Domain\Comments\CommentsDomain;
use Domain\Documents\DocumentsDomain;
use Domain\Inboxes\InboxesDomain;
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

return [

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
        ActorsDomain::class,
        AgentsDomain::class,
        InboxesDomain::class,
        ChatDomain::class,
        TasksDomain::class,
        PlansDomain::class,
        RulesDomain::class,
        NotificationsDomain::class,
        ProjectsDomain::class,
        CommentsDomain::class,
        RemindersDomain::class,
        SkillsDomain::class,
        ProfilesDomain::class,
        DocumentsDomain::class,
        QuestionsDomain::class,
        MemoryDomain::class,
        ScriptsDomain::class,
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
        | The journal's address for agents
        |--------------------------------------------------------------------------
        |
        | The app's fixed address on the agent daemon's network, which an agent's
        | container reaches the journal at as the host journal.
        |
        */

        'journal_address' => env('JOURNAL_DOCKER_JOURNAL_ADDRESS', '172.30.209.10'),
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
            'email' => env('LOCAL_SIGN_IN_EMAIL', ''),
            'password' => env('LOCAL_SIGN_IN_PASSWORD', ''),
        ],
    ],

];
