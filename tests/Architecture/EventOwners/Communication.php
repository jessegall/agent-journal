<?php

declare(strict_types=1);

use App\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Inboxes\Events\InboxForwardingStarted;
use App\Inboxes\Events\InboxJoined;
use App\Inboxes\Events\InboxLeft;
use App\Inboxes\Events\InboxMessageNumberTaken;
use App\Inboxes\Events\InboxNameBound;
use App\Inboxes\Events\InboxOpened;
use App\Inboxes\Events\InboxRemovalRequested;
use App\Messages\Events\MessageClaimed;
use App\Messages\Events\MessageDeliveryChanged;
use App\Messages\Events\MessageHandlingAdvanced;
use App\Messages\Events\MessageHandlingDelivered;
use App\Messages\Events\MessageHandlingGranted;
use App\Messages\Events\MessageRead;
use App\Messages\Events\MessageReadAgain;
use App\Messages\Events\MessageReadWorkFound;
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
use App\States\Data\StackTarget;
use Tests\Architecture\Support\EventRole;

/**
 * The events of Communication with their role, owning transition or the files that send them.
 * Each row fact names its owning transition and a sample; every other event names the files that send it.
 * EventProducerTest fails on any producer not listed here.
 */
return [
    MessageReadWorkFound::class => [
        'role' => EventRole::CommandFact,
        'migrated' => false,
        'producers' => ['app/States/MessageRootState.php'],
        'sample' => fn () => new MessageReadWorkFound(new StackTarget('agent', 'session'), 'inbox', 'message'),
    ],
    MessageDeliveryChanged::class => [
        'role' => EventRole::RowFact,
        'owner' => ['Message::markDelivered', 'Message::failDelivery', 'Message::retryDelivery'],
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new MessageDeliveryChanged('message', 'inbox'),
    ],
    UploadStored::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Upload::create',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new UploadStored('upload'),
    ],
    UploadAttached::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Upload::attachTo',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new UploadAttached('upload', 'message'),
    ],
    MessageRead::class => [
        'role' => EventRole::RowFact,
        'owner' => 'MessageReadEntry::create',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new MessageRead('message', 'inbox', ActorReference::ofClass(Agent::class, 'agent')),
    ],
    MessageClaimed::class => [
        'role' => EventRole::RowFact,
        'owner' => 'MessageHandling::create',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new MessageClaimed('message', 'inbox', ActorReference::ofClass(Agent::class, 'agent')),
    ],
    MessageHandlingGranted::class => [
        'role' => EventRole::RowFact,
        'owner' => 'MessageHandling::create',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new MessageHandlingGranted(
            'message',
            'inbox',
            ActorReference::ofClass(Agent::class, 'agent'),
        ),
    ],
    MessageSent::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Message::create',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new MessageSent('message', 'inbox', 1, null, ActorReference::ofClass(Agent::class, 'agent')),
    ],
    NotificationsChanged::class => [
        'role' => EventRole::RowFact,
        'owner' => [
            'NotificationScope::addReceipt',
            'NotificationScope::changeUnread',
            'NotificationScope::recordChange',
        ],
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new NotificationsChanged('scope'),
    ],
    NotificationsCancelled::class => [
        'role' => EventRole::CommandFact,
        'migrated' => false,
        'producers' => [
            'app/Notifications/NotificationService.php',
        ],
    ],
    NotificationsMarkAllStarted::class => [
        'role' => EventRole::RowFact,
        'owner' => 'NotificationScope::beginMarkAll',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new NotificationsMarkAllStarted('scope', 10),
    ],
    NotificationsMarkAllAdvanced::class => [
        'role' => EventRole::RowFact,
        'owner' => 'NotificationScope::advanceMarkAll',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new NotificationsMarkAllAdvanced('scope', 5),
    ],
    NotificationsMarkAllFinished::class => [
        'role' => EventRole::RowFact,
        'owner' => 'NotificationScope::finishMarkAll',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new NotificationsMarkAllFinished('scope'),
    ],
    NotificationReceiptRead::class => [
        'role' => EventRole::RowFact,
        'owner' => 'NotificationReceipt::markRead',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new NotificationReceiptRead('receipt'),
    ],
    NotificationReceiptHidden::class => [
        'role' => EventRole::RowFact,
        'owner' => 'NotificationReceipt::hide',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new NotificationReceiptHidden('receipt'),
    ],
    NotificationReceiptRevealed::class => [
        'role' => EventRole::RowFact,
        'owner' => 'NotificationReceipt::reveal',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new NotificationReceiptRevealed('receipt'),
    ],
    InboxMessageNumberTaken::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Inbox::takeMessageNumber',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new InboxMessageNumberTaken('inbox'),
    ],
    UserPresenceConfirmed::class => [
        'role' => EventRole::RowFact,
        'owner' => 'UserPresence::heartbeatAt',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new UserPresenceConfirmed('presence'),
    ],
    InboxOpened::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Inbox::create',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new InboxOpened('inbox'),
    ],
    InboxRemovalRequested::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Inbox::beginRemoval',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new InboxRemovalRequested('inbox'),
    ],
    InboxNameBound::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Inbox::bindName',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new InboxNameBound('inbox', 'name'),
    ],
    InboxForwardingStarted::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Inbox::forwardToMembers',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new InboxForwardingStarted('inbox'),
    ],
    MessageHandlingAdvanced::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Message::advanceHandlingRevision',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new MessageHandlingAdvanced('message', 2),
    ],
    MessageHandlingDelivered::class => [
        'role' => EventRole::RowFact,
        'owner' => 'MessageHandling::markDelivered',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new MessageHandlingDelivered('message', 'reader'),
    ],
    MessageReadAgain::class => [
        'role' => EventRole::RowFact,
        'owner' => 'MessageReadEntry::readAgain',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new MessageReadAgain('message', 'reader'),
    ],
    InboxJoined::class => [
        'role' => EventRole::RowFact,
        'owner' => 'InboxMember::create',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new InboxJoined('inbox', ActorReference::ofClass(Agent::class, 'agent')),
    ],
    InboxLeft::class => [
        'role' => EventRole::RowFact,
        'owner' => 'InboxMember::leave',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new InboxLeft('inbox', ActorReference::ofClass(Agent::class, 'agent')),
    ],
];
