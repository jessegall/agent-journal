<?php

declare(strict_types=1);

return [
    // ----------[ Domain ]----------

    'domain.description' => 'Give agents work to do, and follow it from open to done.',
    'domain.title' => 'Tasks',

    // ----------[ Card ]----------

    'card.from_task.label' => 'Task :number',

    // ----------[ Actions ]----------

    'actions.delete_question' => 'Delete this task?',
    'actions.deleted' => 'Task deleted.',
    'actions.label' => 'New task',

    // ----------[ Agent Tasks ]----------

    'agent_tasks.show_tasks' => 'Show tasks',

    // ----------[ Creation Forms ]----------

    'creation_forms.label.brief' => 'Brief',
    'creation_forms.label.title' => 'Title',
    'creation_forms.placeholder.what_done_looks' => 'What done looks like',
    'creation_forms.placeholder.what_needs_doing' => 'What needs doing',
    'creation_forms.submit' => 'Create task',
    'creation_forms.title' => 'New task',

    // ----------[ Empty Notice ]----------

    'empty_notice.text' => 'A task is a piece of work for you or an agent, with its brief, log and result.',
    'empty_notice.title' => 'No tasks yet',

    // ----------[ Filters ]----------

    'filters.list.label.all' => 'All',
    'filters.list.label.done' => 'Done',
    'filters.list.label.open' => 'Open',

    // ----------[ From Task ]----------

    'from_task.with_meta' => 'Task :number',

    // ----------[ Landing ]----------

    'landing.ask.label' => 'Ask an agent',
    'landing.ask.line' => 'Say what you want; an agent writes the task for you to check.',
    'landing.finished' => 'Finished last',
    'landing.line.blocked' => ':count blocked',
    'landing.line.open' => ':count open',
    'landing.line.testing' => ':count testing',
    'landing.line.working' => ':count working',
    'landing.next' => 'Next',
    'landing.open' => 'Open',
    'landing.task_line' => 'Task :number · :detail',
    'landing.waiting' => 'Waiting for you',
    'landing.working' => 'Working now',
    'landing.write.label' => 'Write a task',
    'landing.write.line' => 'Give it a title and say when it is done.',

    // ----------[ List Item ]----------

    'list_item.from_task.label' => 'Task :number · :title',

    // ----------[ Mcp ]----------

    'mcp.tools.create.brief.description' => 'What to do and when it is done.',
    'mcp.tools.create.description' => 'Creates an open task with the next task number.',
    'mcp.tools.create.title.description' => 'What the task is, in one line.',
    'mcp.tools.create_log.description' => 'Writes a log line on a task.',
    'mcp.tools.create_log.important.description' => 'Whether the work differs from what the task asked.',
    'mcp.tools.create_log.label' => 'Logged on a task',
    'mcp.tools.create_log.task.description' => 'The number of the task.',
    'mcp.tools.create_log.text.description' => 'Where the work stands.',
    'mcp.tools.delete.description' => 'Deletes a task with its log.',
    'mcp.tools.delete.task.description' => 'The number of the task.',
    'mcp.tools.update.brief.description' => 'The new brief.',
    'mcp.tools.update.description' => 'Changes a task\'s title, brief, status or outcome; what is left out stays.',
    'mcp.tools.update.outcome.description' => 'What was done, when the status ends the task.',
    'mcp.tools.update.status.description' => 'The new status.',
    'mcp.tools.update.task.description' => 'The number of the task.',
    'mcp.tools.update.title.description' => 'The new title.',
    'mcp.tools.index.description' => 'Lists the tasks a page at a time, newest first, with their number, title and status.',

    // ----------[ Navigation ]----------

    'navigation.label' => 'Tasks',

    // ----------[ Reader ]----------

    'reader.added' => 'Added',
    'reader.brief' => 'Brief',
    'reader.changed' => 'Last change',
    'reader.empty_log' => 'Nothing logged yet.',
    'reader.important' => 'Important',
    'reader.important_only' => 'Important only',
    'reader.last_log' => 'Last log :time',
    'reader.today' => 'Today',
    'reader.yesterday' => 'Yesterday',
    'reader.time_format' => 'D MMMM, HH:mm',

    // ----------[ Reader Cancel Reason ]----------

    'reader_cancel_reason' => 'Reason',

    // ----------[ Reader Log ]----------

    'reader_log' => 'Log',

    // ----------[ Reader Result ]----------

    'reader_result' => 'Result',

    // ----------[ Refused ]----------

    'refused.ended' => 'Task :number is finished and cannot be changed to :status.',

    // ----------[ Resource ]----------

    'resource.action_notice' => 'Task :number updated.',
    'resource.created_notice' => 'Task :number created.',

    // ----------[ States ]----------

    'states.root.refusal_for.task' => 'task :number',
    'states.root.refusal_for.you_still_have' => 'You still have :named started: log where it stands and close it, or block it with the reason, before you stop.',

    // ----------[ Status ]----------

    'status.label.blocked' => 'Blocked',
    'status.label.cancelled' => 'Cancelled',
    'status.label.done' => 'Done',
    'status.label.open' => 'Open',
    'status.label.testing' => 'Testing',
    'status.label.working' => 'Working',

    // ----------[ Status Action ]----------

    'status_action.label.block' => 'Block',
    'status_action.label.cancel_task' => 'Cancel task',
    'status_action.label.finish_task' => 'Finish',
    'status_action.label.start' => 'Start',
    'status_action.outcome_label.reason' => 'Reason',
    'status_action.outcome_label.result' => 'Result',
    'status_action.outcome_placeholder.what_was_done' => 'What was done',
    'status_action.outcome_placeholder.why_it_is' => 'Reason for cancelling',

    // ----------[ Title ]----------

    'title' => 'Tasks',

    // ----------[ Scripting ]----------

    'scripting.task_created_payload.author_id' => 'Who created the task.',
    'scripting.task_created_payload.number' => 'The number of the task.',
    'scripting.task_created_payload.status' => 'The status of the task, such as Journal.Tasks.Enums.Status.Open.',
    'scripting.task_created_payload.title' => 'The title of the task.',

    // ----------[ Timeline ]----------

    'timeline.day_format' => 'D MMMM',

    // ----------[ Mark ]----------

    'mark.request' => 'Task request',

    // ----------[ Addressed Record ]----------

    'addressed_record.open_label' => 'Open task',

    // ----------[ Chat Panel ]----------

    'chat_panel.label' => 'Tasks',
    'chat_panel.empty_notice.title' => 'No tasks here',
    'chat_panel.empty_notice.text' => 'Tasks docked in this chat show here.',
];
