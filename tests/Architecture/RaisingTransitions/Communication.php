<?php

declare(strict_types=1);

/**
 * The Communication transitions that raise facts, each called only inside a unit: a command handler, a required
 * listener or a model (ModelRaiseCallerTest).
 */
return [
    'Message::create',
    'Upload::create',
    'Upload::attachTo',
    'NotificationScope::addUnread',
    'NotificationScope::recordChange',
    'NotificationScope::removeUnread',
    'NotificationReceipt::markRead',
    'NotificationReceipt::hide',
    'NotificationReceipt::reveal',
    'Inbox::takeMessageNumber',
    'UserPresence::heartbeatAt',
    'InboxMemberSet::detach',
];
