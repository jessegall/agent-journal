<?php

declare(strict_types=1);

return [
    // ----------[ Domain ]----------

    'domain.description' => 'Set a time for you or an agent to come back to something.',
    'domain.title' => 'Reminders',

    // ----------[ Actions ]----------

    'actions.delete_question' => 'Delete this reminder?',
    'actions.deleted' => 'Reminder deleted.',
    'actions.label' => 'New reminder',
    'actions.mark_done' => 'Mark done',
    'actions.marked_done' => 'Reminder done.',
    'actions.edit_due' => 'Change due time',
    'actions.save_due' => 'Save',
    'actions.snooze' => 'Snooze an hour',
    'actions.snoozed' => 'Reminder snoozed.',

    // ----------[ Creation Forms ]----------

    'creation_forms.label.due' => 'Due',
    'creation_forms.label.title' => 'Reminder',
    'creation_forms.placeholder.title' => 'What to do',
    'creation_forms.submit' => 'Create reminder',
    'creation_forms.title' => 'New reminder',

    // ----------[ Empty Notice ]----------

    'empty_notice.text' => 'Reminders notify you at the time you set.',
    'empty_notice.title' => 'No reminders yet',

    // ----------[ From Reminder ]----------

    'from_reminder.title' => 'Reminder :number',

    // ----------[ Due ]----------

    'due.title' => 'Reminder',

    // ----------[ Mcp ]----------

    'mcp.tools.create.description' => 'Creates a reminder with the next reminder number.',
    'mcp.tools.create.due_at.description' => 'When it is due, as an ISO 8601 time with its offset, such as 2026-12-24T09:00:00+01:00.',
    'mcp.tools.create.title.description' => 'What to do, in one line.',
    'mcp.tools.delete.description' => 'Deletes a reminder.',
    'mcp.tools.delete.reminder.description' => 'The id of the reminder.',
    'mcp.tools.update.description' => 'Changes a reminder; what is left out stays.',
    'mcp.tools.update.due_at.description' => 'When it is due, as an ISO 8601 time with its offset, such as 2026-12-24T09:00:00+01:00.',
    'mcp.tools.update.reminder.description' => 'The id of the reminder.',
    'mcp.tools.update.status.description' => 'The new status.',
    'mcp.tools.update.title.description' => 'What to do, in one line.',
    'mcp.tools.index.description' => 'Lists the reminders a page at a time, newest first, with their id, number, title, due time and status.',

    // ----------[ Navigation ]----------

    'navigation.label' => 'Reminders',

    // ----------[ Reader Due ]----------

    'reader_due' => 'Due',

    // ----------[ Reader Status ]----------

    'reader_status' => 'Status',

    // ----------[ Refused ]----------

    'refused.ended' => 'Reminder :number has ended and cannot be changed.',

    // ----------[ Status ]----------

    'status.label.cancelled' => 'Cancelled',
    'status.label.done' => 'Done',
    'status.label.waiting' => 'Waiting',

    // ----------[ Title ]----------

    'title' => 'Reminders',

    // ----------[ Landing ]----------

    'landing.way_line' => 'Be reminded of something at a set time.',

    // ----------[ Filters ]----------

    'filters.list.label.all' => 'All',
    'filters.list.label.waiting' => 'Waiting',
    'filters.list.label.done' => 'Done',
];
