<?php

declare(strict_types=1);

use App\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Inboxes\Events\InboxForwardingStarted;
use App\Inboxes\Events\InboxJoined;
use App\Inboxes\Events\InboxLeft;
use App\Inboxes\Events\InboxMemberSetDetached;
use App\Inboxes\Events\InboxMessageNumberTaken;
use App\Inboxes\Events\InboxNameBound;
use App\Inboxes\Events\InboxOpened;
use App\Inboxes\Events\InboxRemovalRequested;
use App\Inboxes\Events\InboxRenamed;
use App\Messages\Events\MessageDeliveryChanged;
use App\Messages\Events\MessageHandlingAdvanced;
use App\Messages\Events\MessageHandlingDelivered;
use App\Messages\Events\MessageHandlingGranted;
use App\Messages\Events\MessageRead;
use App\Messages\Events\MessageReadAgain;
use App\Messages\Events\MessageSent;
use App\Messages\Events\NotificationsCancelled;
use App\Messages\Events\NotificationsChanged;
use App\Messages\Events\UploadAttached;
use App\Messages\Events\UploadStored;
use App\Notifications\Events\NotificationReceiptHidden;
use App\Notifications\Events\NotificationReceiptRead;
use App\Notifications\Events\NotificationReceiptRevealed;
use App\Notifications\Events\NotificationsMarkAllAdvanced;
use App\Notifications\Events\NotificationsMarkAllFinished;
use App\Notifications\Events\NotificationsMarkAllStarted;
use App\Sessions\Events\UserPresenceConfirmed;
use Tests\Architecture\Support\EventRole;

/**
 * The events of Communication with their role, owning transition or the files that send them.
 * Each row fact names its owning transition and a sample; every other event names the files that send it.
 * EventProducerTest fails on any producer not listed here.
 */
return [
    MessageDeliveryChanged::class => [
        'role' => EventRole::RecordFact,
        'owner' => ['Message::markDelivered', 'Message::failDelivery', 'Message::retryDelivery'],
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new MessageDeliveryChanged('message', 'inbox'),
    ],
    UploadStored::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Upload::create',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new UploadStored('upload'),
    ],
    UploadAttached::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Upload::attachTo',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new UploadAttached('upload', 'message'),
    ],
    MessageRead::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'MessageReadEntry::create',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new MessageRead('message', 'inbox', ActorReference::ofClass(Agent::class, 'agent')),
    ],
    MessageHandlingGranted::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'MessageHandling::create',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new MessageHandlingGranted(
            'message',
            'inbox',
            ActorReference::ofClass(Agent::class, 'agent'),
        ),
    ],
    MessageSent::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Message::create',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new MessageSent('message', 'inbox', 1, null, ActorReference::ofClass(Agent::class, 'agent')),
    ],
    NotificationsChanged::class => [
        'role' => EventRole::RecordFact,
        'owner' => [
            'NotificationScope::addReceipt',
            'NotificationScope::changeUnread',
            'NotificationScope::recordChange',
        ],
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new NotificationsChanged('scope'),
    ],
    NotificationsCancelled::class => [
        'role' => EventRole::CommandFact,
        'migrated' => false,
        'builders' => [
            'app/Notifications/NotificationService.php',
        ],
    ],
    NotificationsMarkAllStarted::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'NotificationScope::beginMarkAll',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new NotificationsMarkAllStarted('scope', 10),
    ],
    NotificationsMarkAllAdvanced::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'NotificationScope::advanceMarkAll',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new NotificationsMarkAllAdvanced('scope', 5),
    ],
    NotificationsMarkAllFinished::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'NotificationScope::finishMarkAll',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new NotificationsMarkAllFinished('scope'),
    ],
    NotificationReceiptRead::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'NotificationReceipt::markRead',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new NotificationReceiptRead('receipt'),
    ],
    NotificationReceiptHidden::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'NotificationReceipt::hide',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new NotificationReceiptHidden('receipt'),
    ],
    NotificationReceiptRevealed::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'NotificationReceipt::reveal',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new NotificationReceiptRevealed('receipt'),
    ],
    InboxMessageNumberTaken::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Inbox::takeMessageNumber',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new InboxMessageNumberTaken('inbox'),
    ],
    UserPresenceConfirmed::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'UserPresence::heartbeatAt',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new UserPresenceConfirmed('presence'),
    ],
    InboxOpened::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Inbox::create',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new InboxOpened('inbox'),
    ],
    InboxRemovalRequested::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Inbox::beginRemoval',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new InboxRemovalRequested('inbox'),
    ],
    InboxRenamed::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Inbox::rename',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new InboxRenamed('subject'),
    ],
    InboxNameBound::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Inbox::bindName',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new InboxNameBound('inbox', 'name'),
    ],
    InboxForwardingStarted::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Inbox::forwardToMembers',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new InboxForwardingStarted('inbox'),
    ],
    MessageHandlingAdvanced::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Message::advanceHandlingRevision',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new MessageHandlingAdvanced('message', 2),
    ],
    MessageHandlingDelivered::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'MessageHandling::markDelivered',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new MessageHandlingDelivered('message', 'reader'),
    ],
    MessageReadAgain::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'MessageReadEntry::readAgain',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new MessageReadAgain('message', 'reader'),
    ],
    InboxJoined::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'InboxMember::create',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new InboxJoined('inbox', ActorReference::ofClass(Agent::class, 'agent')),
    ],
    InboxLeft::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'InboxMember::leave',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new InboxLeft('inbox', ActorReference::ofClass(Agent::class, 'agent')),
    ],
    InboxMemberSetDetached::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'InboxMemberSet::detach',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new InboxMemberSetDetached('inbox', 'members'),
    ],
];
