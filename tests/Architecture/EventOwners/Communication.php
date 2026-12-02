<?php

declare(strict_types=1);

use App\Events\Inboxes\InboxForwardingStarted;
use App\Events\Inboxes\InboxJoined;
use App\Events\Inboxes\InboxLeft;
use App\Events\Inboxes\InboxMessageNumberTaken;
use App\Events\Inboxes\InboxNameBound;
use App\Events\Inboxes\InboxOpened;
use App\Events\Messages\DelegationMessageSent;
use App\Events\Messages\MessageClaimed;
use App\Events\Messages\MessageDeliveryChanged;
use App\Events\Messages\MessageHandlingAdvanced;
use App\Events\Messages\MessageHandlingDelivered;
use App\Events\Messages\MessageHandlingGranted;
use App\Events\Messages\MessageRead;
use App\Events\Messages\MessageReadAgain;
use App\Events\Messages\MessageSent;
use App\Events\Messages\MessageTaggedWithJob;
use App\Events\Messages\NotificationReceiptHidden;
use App\Events\Messages\NotificationReceiptRead;
use App\Events\Messages\NotificationReceiptRevealed;
use App\Events\Messages\NotificationsCancelled;
use App\Events\Messages\NotificationsChanged;
use App\Events\Messages\NotificationsMarkAllAdvanced;
use App\Events\Messages\NotificationsMarkAllFinished;
use App\Events\Messages\NotificationsMarkAllStarted;
use App\Events\Messages\UserPresenceConfirmed;
use App\Models\Agents\Agent;
use App\Support\ActorReference;
use Tests\Architecture\Support\EventRole;

/**
 * The events of Communication with their role, owning transition or the files that send them.
 * Each row fact names its owning transition and a sample; every other event names the files that send it.
 * EventProducerTest fails on any producer not listed here.
 */
return [
    MessageDeliveryChanged::class => [
        'role' => EventRole::RowFact,
        'owner' => ['Message::markDelivered', 'Message::failDelivery', 'Message::retryDelivery'],
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new MessageDeliveryChanged('message', 'inbox'),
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
    DelegationMessageSent::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Message::createForJob',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new DelegationMessageSent('message', 'inbox', 'job', 'brief', ActorReference::ofClass(Agent::class, 'agent')),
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
            'app/Notifications/Notifications.php',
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
    MessageTaggedWithJob::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Message::tagJob',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new MessageTaggedWithJob('message', 'job'),
    ],
];
