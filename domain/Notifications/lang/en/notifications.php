<?php

declare(strict_types=1);

return [
    // ----------[ Action ]----------

    'action.label.mark_read' => 'Mark as read',
    'action.label.mark_unread' => 'Mark as unread',

    // ----------[ Actions ]----------

    'actions.delete_question' => 'Delete “:name”?',
    'actions.deleted' => 'Notification deleted',
    'actions.label' => 'Mark all as read',
    'actions.marked_read' => '{1} 1 notification marked as read|[0,*] :count notifications marked as read',

    // ----------[ Automation ]----------

    'automation.done' => 'Notified',
    'automation.example.blocked.line' => 'Notifies you when an agent is blocked',
    'automation.example.blocked.name' => 'Agent is blocked',
    'automation.example.blocked.phrase' => 'blocked',
    'automation.example.blocked.text' => 'An agent is blocked.',
    'automation.example.blocked.when' => '“blocked”',
    'automation.example.site.explanation' => 'Opens the page.',
    'automation.example.site.line' => 'Checks every five minutes',
    'automation.example.site.name' => 'Site is down',
    'automation.example.site.text' => 'The site is down.',
    'automation.example.site.when' => 'Check fails',
    'automation.label' => 'Notify me',

    // ----------[ Bell ]----------

    'bell.empty_label' => 'No notifications yet',
    'bell.label' => 'Notifications',
    'bell.see_all_label' => 'See all notifications',
    'bell.unread_label' => 'unread',

    // ----------[ Domain ]----------

    'domain.description' => 'Get notified when work is done or an agent needs you.',
    'domain.title' => 'Notifications',

    // ----------[ Artifact ]----------

    'artifact.commented' => 'Visitors commented on artifact::id',
    'artifact.commented_title' => 'New visitor comments',
    'artifact.left_broken' => ':agent stopped without repairing :screens.',
    'artifact.left_broken_title' => 'Artifact :number has screens not shown',
    'artifact.shared' => 'Anyone with the link can open “:title”.',
    'artifact.shared_title' => ':name shared your artifact',

    // ----------[ Empty Notice ]----------

    'empty_notice.title' => 'No notifications yet',

    // ----------[ Extension ]----------

    'extension.failed' => 'See Settings → Extensions.',
    'extension.failed_title' => 'Couldn’t install :name',
    'extension.installed' => 'See Settings → Extensions.',
    'extension.installed_title' => ':name installed',
    'extension.left_out' => ':package isn’t compatible with this version. Missing: :missing.',
    'extension.left_out_title' => 'Extension turned off',

    // ----------[ Filters ]----------

    'filters.list.label.all' => 'All',
    'filters.list.label.unread' => 'Unread',

    // ----------[ From Notification ]----------

    'from_notification.since_label' => 'Since',
    'from_notification.with_meta' => 'Notification :number',

    // ----------[ Landing ]----------

    'landing.line' => '{0} No unread|{1} 1 unread|[2,*] :count unread',

    // ----------[ Mcp ]----------

    'mcp.tools.create.description' => 'Creates a notification with the next notification number.',
    'mcp.tools.create.recipient.description' => 'The id of the actor it is for.',
    'mcp.tools.create.text.description' => 'More about it, in plain words.',
    'mcp.tools.create.title.description' => 'What happened, in one line.',
    'mcp.tools.delete.description' => 'Deletes a notification.',
    'mcp.tools.delete.notification.description' => 'The id of the notification.',
    'mcp.tools.update.description' => 'Changes a notification; what is left out stays.',
    'mcp.tools.update.notifications.description' => 'The notifications to change, by id.',
    'mcp.tools.update.recipient.description' => 'The id of the actor it is for.',
    'mcp.tools.update.status.description' => 'The new status.',
    'mcp.tools.update.text.description' => 'More about it, in plain words.',
    'mcp.tools.update.title.description' => 'What happened, in one line.',

    // ----------[ Navigation ]----------

    'navigation.label' => 'Notifications',
    'navigation.words' => 'alerts, news',

    // ----------[ Resource ]----------

    'resource.action_notice' => 'Notification :number: :label',

    // ----------[ Status ]----------

    'status.label.read' => 'Read',
    'status.label.unread' => 'Unread',

    // ----------[ Storage ]----------

    'storage.full' => 'See Settings → Storage.',
    'storage.full_title' => 'Storage over limit',
    'storage.low_disk' => ':disk has :free GB free.',
    'storage.low_disk_title' => 'Low disk space',

    // ----------[ Title ]----------

    'title' => 'Notifications',

    // ----------[ Search ]----------

    'search.notification' => 'Notification',

    // ----------[ Service ]----------

    'service.back' => ':service restarted after stopping (:reason).',
    'service.back_title' => 'Service restarted',
    'service.down' => ':service stopped (:reason) and didn’t restart.',
    'service.down_title' => 'Service down',

    // ----------[ Unanswered Stops ]----------

    'unanswered_stops.answer' => ':name hasn’t answered your message in :chat after 3 reminders.',
    'unanswered_stops.read' => ':name hasn’t read your report in :chat after 3 reminders.',
    'unanswered_stops.read_and_answer' => ':name hasn’t answered your report in :chat after 3 reminders.',
    'unanswered_stops.report' => ':name hasn’t reported in :chat after 3 reminders.',
    'unanswered_stops.title' => ':name hasn’t answered',

    // ----------[ Untaken News ]----------

    'untaken_news.text' => '1 message queued|:count messages queued',
    'untaken_news.title' => ':name is not responding',
];
