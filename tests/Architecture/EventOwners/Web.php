<?php

declare(strict_types=1);

use App\Http\Events\AgentActivityChanged;
use App\Http\Events\InboxAccessEnded;
use App\Http\Events\LivePropInvalidated;
use App\Http\Events\NotificationsInvalidated;
use App\Http\Events\PageChanged;
use App\Http\Events\PageDataChanged;
use App\Http\Events\ProtectedViewInvalidated;
use App\Http\Events\RunningCommandChanged;
use App\Http\Events\RunOutputChanged;
use Tests\Architecture\Support\EventRole;

/**
 * The events of Web with their role, owning transition or the files that send them.
 * Each row fact names its owning transition and a sample; every other event names the files that send it.
 * EventProducerTest fails on any producer not listed here.
 */
return [
    PageDataChanged::class => [
        'role' => EventRole::Projection,
        'migrated' => false,
        'producers' => [
            'app/Accounts/Listeners/NotifySignInReceipts.php',
            'app/Agents/AgentToolCallLogService.php',
            'app/Http/InstallationChanges.php',
            'app/Http/Middleware/RecordRequests.php',
        ],
    ],
    LivePropInvalidated::class => [
        'role' => EventRole::Projection,
        'migrated' => false,
        'producers' => ['app/Http/Listeners/BroadcastPageChange.php'],
    ],
    AgentActivityChanged::class => [
        'role' => EventRole::Projection,
        'migrated' => false,
        'producers' => [
            'app/Http/Listeners/BroadcastPageChange.php',
        ],
    ],
    RunOutputChanged::class => [
        'role' => EventRole::Projection,
        'migrated' => false,
        'producers' => [
            'app/Http/Listeners/BroadcastPageChange.php',
        ],
    ],
    PageChanged::class => [
        'role' => EventRole::Projection,
        'migrated' => false,
        'producers' => [
            'app/Http/Listeners/BroadcastPageChange.php',
            'app/Problems/Listeners/NotifyProblemHandoffRead.php',
            'app/Problems/Listeners/NotifyProblemOwner.php',
        ],
    ],
    InboxAccessEnded::class => [
        'role' => EventRole::Projection,
        'migrated' => false,
        'producers' => [
            'app/Inboxes/Listeners/NotifyInboxAccessEnded.php',
        ],
    ],
    NotificationsInvalidated::class => [
        'role' => EventRole::Projection,
        'migrated' => false,
        'producers' => [
            'app/Messages/Listeners/BroadcastNotificationChanges.php',
        ],
    ],
    ProtectedViewInvalidated::class => [
        'role' => EventRole::Projection,
        'migrated' => false,
        'producers' => [
            'app/Http/ProtectedViews.php',
        ],
    ],
    RunningCommandChanged::class => [
        'role' => EventRole::Projection,
        'migrated' => false,
        'producers' => [
            'app/Sessions/Listeners/BroadcastRunningCommand.php',
        ],
    ],
];
