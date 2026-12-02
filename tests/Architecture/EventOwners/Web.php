<?php

declare(strict_types=1);

use App\Http\Events\AgentActivityChanged;
use App\Http\Events\InboxAccessEnded;
use App\Http\Events\NotificationsInvalidated;
use App\Http\Events\PageChanged;
use App\Http\Events\ProtectedViewInvalidated;
use App\Http\Events\RunningCommandChanged;
use Tests\Architecture\Support\EventRole;

/**
 * The events of Web with their role, owning transition or the files that send them.
 * Each row fact names its owning transition and a sample; every other event names the files that send it.
 * EventProducerTest fails on any producer not listed here.
 */
return [
    AgentActivityChanged::class => [
        'role' => EventRole::Projection,
        'migrated' => false,
        'producers' => [
            'app/Navigation/Listeners/BroadcastPageChange.php',
        ],
    ],
    PageChanged::class => [
        'role' => EventRole::Projection,
        'migrated' => false,
        'producers' => [
            'app/Navigation/Listeners/BroadcastPageChange.php',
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
            'app/Support/ViewInvalidation.php',
        ],
    ],
    RunningCommandChanged::class => [
        'role' => EventRole::Projection,
        'migrated' => false,
        'producers' => [
            'app/Support/Listeners/BroadcastRunningCommand.php',
        ],
    ],
];
