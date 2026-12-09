<?php

declare(strict_types=1);

use App\Http\Events\AgentActivityChanged;
use App\Http\Events\InboxAccessEnded;
use App\Http\Events\LiveValueInvalidated;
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
        'builders' => [
            'app/Accounts/Listeners/NotifySignInReceipt.php',
            'app/Agents/Commands/RecordToolCall/RecordToolCallHandler.php',
            'app/Http/InstallationChangePublisher.php',
            'app/Http/Middleware/Support/RecordRequest.php',
            'app/Sessions/Listeners/NotifyTurnThinking.php',
        ],
    ],
    LiveValueInvalidated::class => [
        'role' => EventRole::Projection,
        'migrated' => false,
        'builders' => ['app/Http/Listeners/BroadcastPageChange.php'],
    ],
    AgentActivityChanged::class => [
        'role' => EventRole::Projection,
        'migrated' => false,
        'builders' => [
            'app/Http/Listeners/BroadcastPageChange.php',
        ],
    ],
    RunOutputChanged::class => [
        'role' => EventRole::Projection,
        'migrated' => false,
        'builders' => [
            'app/Http/Listeners/BroadcastPageChange.php',
        ],
    ],
    PageChanged::class => [
        'role' => EventRole::Projection,
        'migrated' => false,
        'builders' => [
            'app/Http/Listeners/BroadcastPageChange.php',
        ],
    ],
    InboxAccessEnded::class => [
        'role' => EventRole::Projection,
        'migrated' => false,
        'builders' => [
            'app/Inboxes/Listeners/NotifyInboxAccessEnded.php',
        ],
    ],
    NotificationsInvalidated::class => [
        'role' => EventRole::Projection,
        'migrated' => false,
        'builders' => [
            'app/Messages/Listeners/BroadcastNotificationChange.php',
        ],
    ],
    ProtectedViewInvalidated::class => [
        'role' => EventRole::Projection,
        'migrated' => false,
        'builders' => [
            'app/Messages/Listeners/NotifyReceiptsCancelled.php',
            'app/Sharing/Listeners/BroadcastProtectedViewInvalidation.php',
        ],
    ],
    RunningCommandChanged::class => [
        'role' => EventRole::Projection,
        'migrated' => false,
        'builders' => [
            'app/Sessions/Listeners/BroadcastRunningCommand.php',
        ],
    ],
];
