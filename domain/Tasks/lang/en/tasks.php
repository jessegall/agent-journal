<?php

declare(strict_types=1);

return [
    // ----------[ Actions ]----------

    'actions.copy_reference' => 'Copy reference',
    'actions.delete_question' => 'Delete this task?',
    'actions.deleted' => 'Task deleted',
    'actions.give' => 'Assign',
    'actions.label' => 'New task',
    'actions.move' => 'Move',
    'actions.remove_wait' => 'Remove',
    'actions.unblock' => 'Unblock',

    // ----------[ Addressed Record ]----------

    'addressed_record.open_label' => 'Open task',

    // ----------[ Agent Tasks ]----------

    'agent_tasks.show_tasks' => 'Show tasks',

    // ----------[ Automation ]----------

    'automation.completed' => 'Task done',
    'automation.example.packages.brief' => "Update what is safe, one package at a time.\nRun the tests after each one.",
    'automation.example.packages.line' => 'A monthly task to update packages',
    'automation.example.packages.name' => 'Update packages',
    'automation.example.packages.title' => 'Update the packages',
    'automation.example.packages.when' => 'Every month',
    'automation.example.review.line' => 'A second agent looks at the work',
    'automation.example.review.name' => 'Review done tasks',
    'automation.example.review.profile' => 'Reviewer',
    'automation.example.review.role' => 'Reviewer',
    'automation.example.review.when' => 'Task done',
    'automation.example.review.work' => "Read the task and what was changed for it.\nWrite what is wrong or missing in the log of the task.",
    'automation.for' => 'for',
    'automation.in' => 'in',
    'automation.made' => 'Task created',
    'automation.make' => 'Create task',
    'automation.needs_chat' => 'Choose a chat.',
    'automation.open_on_check' => 'Unblock task',
    'automation.opened_on_check' => 'Task unblocked',
    'automation.outside' => 'Creates a task in another project',

    // ----------[ Block Dialog ]----------

    'block_dialog.check' => 'Unblock when command passes',
    'block_dialog.check_hint' => 'Test command',
    'block_dialog.nothing' => 'None',
    'block_dialog.reason' => 'Reason',
    'block_dialog.reason_placeholder' => 'Reason for blocking',
    'block_dialog.submit' => 'Block',
    'block_dialog.title' => 'Block task :task',
    'block_dialog.until' => 'Blocked until',
    'block_dialog.waits_for' => 'Waiting for',

    // ----------[ Card ]----------

    'card.from_task.label' => 'Task :number',

    // ----------[ Chat Panel ]----------

    'chat_panel.empty_notice.text' => 'Tasks from this chat appear here',
    'chat_panel.empty_notice.title' => 'No tasks yet',
    'chat_panel.ended_notice.text' => 'New tasks appear here',
    'chat_panel.ended_notice.title' => 'All tasks done',
    'chat_panel.in_focus' => 'Current',
    'chat_panel.label' => 'Tasks',

    // ----------[ Complexity ]----------

    'complexity.label.1' => 'Very simple',
    'complexity.label.2' => 'Simple',
    'complexity.label.3' => 'Normal',
    'complexity.label.4' => 'Complex',
    'complexity.label.5' => 'Very complex',
    'complexity.line.1' => 'Small change, no decisions',
    'complexity.line.2' => 'One file, clear approach',
    'complexity.line.3' => 'A few files in one area',
    'complexity.line.4' => 'Several areas or open decisions',
    'complexity.line.5' => 'Requires a design or is high risk',

    // ----------[ Creation Forms ]----------

    'creation_forms.label.brief' => 'Brief',
    'creation_forms.label.holder' => 'Assignee',
    'creation_forms.label.project' => 'Project',
    'creation_forms.label.title' => 'Title',
    'creation_forms.placeholder.what_done_looks' => 'Acceptance criteria',
    'creation_forms.placeholder.what_needs_doing' => 'Description',
    'creation_forms.submit' => 'Create task',
    'creation_forms.title' => 'New task',

    // ----------[ Domain ]----------

    'domain.description' => 'Assign work to agents and track it until it’s done.',
    'domain.title' => 'Tasks',

    // ----------[ Empty Notice ]----------

    'empty_notice.text' => 'Work for you and your agents',
    'empty_notice.title' => 'No tasks yet',

    // ----------[ Example ]----------

    'example.card.brief' => 'Customers pay when they order, so no bread goes to waste.',
    'example.card.outcome' => 'Tested with the bank’s test card',
    'example.card.title' => 'Accept card payments',
    'example.hours.brief' => 'Include the days we’re closed.',
    'example.hours.outcome' => 'Added to the home page, including holidays',
    'example.hours.title' => 'Add opening hours to the site',
    'example.message.brief' => 'A short message with the order number and the closing time of today.',
    'example.message.title' => 'Send a message when an order is ready',
    'example.names.olive' => 'Olive',
    'example.names.pepper' => 'Pepper',
    'example.needs.brief' => 'Customers with an allergy ask for this before they order. Name every bread with nuts, or that may touch them.',
    'example.needs.title' => 'Show which breads contain nuts',
    'example.phone.brief' => 'The order button is cut off on small phones.',
    'example.phone.outcome' => 'Tested on three phones',
    'example.phone.title' => 'Fix the order page on mobile',
    'example.pick-up.brief' => 'Offer every half hour the shop is open. Leave out the times that are full.',
    'example.pick-up.log.ready' => 'Every half hour shows, and full times are left out. Ready to try.',
    'example.pick-up.title' => 'Let customers choose a pick-up time',
    'example.prices.brief' => 'Compare each price in the shop with the till, and list the ones that differ.',
    'example.prices.title' => 'Check the prices against the till',
    'example.project' => 'Web shop',
    'example.sold-out.brief' => "People still order bread we no longer have. Show “Sold out” on the card of that bread, and offer another one.\n\nDone when nobody can put sold-out bread in the basket, also on a phone.",
    'example.sold-out.log.card' => 'The card says “Sold out” and the button is gone. Next: the basket.',
    'example.sold-out.log.missing' => 'Rye and spelt have no number in the till. They show as in stock until somebody adds them.',
    'example.sold-out.log.read' => 'Read the brief and started.',
    'example.sold-out.log.till' => 'The till already counts every loaf, so the shop reads that number. No new list to keep.',
    'example.sold-out.title' => 'Show which bread is sold out',
    'example.sourdough.brief' => 'Tell where the starter comes from and how long the dough rests. Half a page is enough.',
    'example.sourdough.title' => 'Write a page about our sourdough',
    'example.subscription.brief' => 'A loaf every week, paid once a month.',
    'example.subscription.outcome' => 'Not before the summer',
    'example.subscription.title' => 'Offer bread subscriptions',

    // ----------[ Filters ]----------

    'filters.groups.all' => 'All',
    'filters.list.label.all' => 'All',
    'filters.list.label.done' => 'Done',
    'filters.list.label.open' => 'Open',

    // ----------[ From Task ]----------

    'from_task.with_meta' => 'Task :number',

    // ----------[ Frontend ]----------

    'frontend.model_levels.from' => 'From',
    'frontend.model_levels.hint' => 'Task complexity range for each model. Agents must give a reason to use a model for simpler tasks.',
    'frontend.model_levels.level_of' => ':word level of :model',
    'frontend.model_levels.range' => ':from – :upTo',
    'frontend.model_levels.title' => 'Model levels',
    'frontend.model_levels.up_to' => 'Up to',
    'frontend.words.from' => 'From :record',
    'frontend.words.task' => 'Task',

    // ----------[ Give Dialog ]----------

    'give_dialog.submit' => 'Assign',
    'give_dialog.title' => 'Assign task :task',

    // ----------[ Holder ]----------

    'holder.anyone' => 'Unassigned',
    'holder.me' => 'Me',
    'holder.needed' => 'Needs an assignee',
    'holder.waits_for_terminal' => 'Waiting for terminal',

    // ----------[ Landing ]----------

    'landing.count' => '{1} :count task|[2,*] :count tasks',
    'landing.finished' => 'Recently done',
    'landing.line.blocked' => ':count blocked',
    'landing.line.open' => ':count open',
    'landing.line.started' => ':count started',
    'landing.line.testing' => ':count testing',
    'landing.needs_holder' => 'Needs an assignee',
    'landing.next' => 'Next',
    'landing.open' => 'Open',
    'landing.started' => 'Started',
    'landing.task_line' => 'Task :number · :detail',
    'landing.waiting' => 'Needs you',
    'landing.write.label' => 'New task',
    'landing.write.line' => 'Add a title and acceptance criteria',

    // ----------[ List Item ]----------

    'list_item.from_task.label' => 'Task :number · :title',

    // ----------[ Mark ]----------

    'mark.created' => 'Task created',
    'mark.created_group' => ':count tasks created',

    // ----------[ Mcp ]----------

    'mcp.tools.assign.description' => 'Gives a task of yours, of your subagents or that nobody has to another agent or a user, who is told, or leaves it to anyone. One that was started becomes open again. Several at once go with tasks_assign_many.',
    'mcp.tools.assign.done' => 'Gave a task to somebody',
    'mcp.tools.assign.holder.description' => 'Who gets it: the id of an agent from agents_index, the id of a user, or anyone to leave it to whoever starts it.',
    'mcp.tools.assign.task.description' => 'The id of the task.',
    'mcp.tools.assign_many.description' => 'Gives several tasks at once to an agent or a user, who is told once and goes through them without asking for more. Takes the same tasks as tasks_assign; when one is refused, none is given.',
    'mcp.tools.assign_many.done' => 'Gave tasks to somebody',
    'mcp.tools.assign_many.tasks.description' => 'The ids of the tasks.',
    'mcp.tools.create.brief.description' => 'What to do and when it is done.',
    'mcp.tools.create.complexity.description' => 'How hard it is, from 1 for a line or two to 5 for a design with risk; leave it out when you do not know.',
    'mcp.tools.create.description' => 'Creates an open task with the next task number, of your own unless you name who is to do it.',
    'mcp.tools.create.holder.description' => 'Who is to do it: the id of an agent or a user, or anyone to leave it to whoever starts it. Leave it out for a task of your own.',
    'mcp.tools.create.messages.description' => 'The ids of the messages the task comes from, such as the one that asks for it: each then shows a link to the task.',
    'mcp.tools.create.priority.description' => 'How soon it is to be done, from 0 to 50: 10 is low, 20 normal, 30 high and 40 critical; a number between two puts it just above or below the others.',
    'mcp.tools.create.project.description' => 'The id of the project it is for, or none for a task outside every project. Leave it out for the project you work in.',
    'mcp.tools.create.title.description' => 'What the task is, in one line.',
    'mcp.tools.create_log.description' => 'Writes a log line on a task of yours or of your subagents.',
    'mcp.tools.create_log.done' => 'Wrote in the log of a task',
    'mcp.tools.create_log.important.description' => 'Whether the work differs from what the task asked.',
    'mcp.tools.create_log.task.description' => 'The id of the task.',
    'mcp.tools.create_log.text.description' => 'Where the work stands.',
    'mcp.tools.delete.description' => 'Deletes a task of yours or of your subagents with its log.',
    'mcp.tools.delete.task.description' => 'The id of the task.',
    'mcp.tools.index.description' => 'Lists your tasks a page at a time, newest first, with their id, number, title, status, who has it, project, priority and complexity. With a number it gives that one task, whoever has it, with its brief and outcome.',
    'mcp.tools.move.description' => 'Moves a task of yours or of your subagents to another project. One that was started becomes open again.',
    'mcp.tools.move.done' => 'Moved a task',
    'mcp.tools.move.project.description' => 'The id of the project from projects_index, or none for no project.',
    'mcp.tools.move.task.description' => 'The id of the task.',
    'mcp.tools.overview.description' => 'Reads one task whole, as you work from it: its brief, status, project, priority and next step, and every message, comment and log line on it. Read it before you start a task given to you.',
    'mcp.tools.overview.done' => 'Read a task',
    'mcp.tools.overview.next.blocked' => 'It waits on what its outcome or its newest log line names; take it up once that is settled.',
    'mcp.tools.overview.next.cancelled' => 'It was cancelled; nothing is left to do.',
    'mcp.tools.overview.next.completed' => 'It is done; nothing is left to do.',
    'mcp.tools.overview.next.open' => 'Start it with tasks_update, then log where it stands as you work.',
    'mcp.tools.overview.next.started' => 'Go on from the newest log line; log significant steps, and set it to testing once built.',
    'mcp.tools.overview.next.testing' => 'Check it works for real; complete it once you saw it working.',
    'mcp.tools.overview.task.description' => 'The id of the task.',
    'mcp.tools.update.brief.description' => 'The new brief.',
    'mcp.tools.update.check.description' => 'With blocked: a command that opens it once it passes. Your user approves it first.',
    'mcp.tools.update.description' => 'Changes the title, brief, status, outcome, priority or complexity of a task of yours or of your subagents; what is left out stays. Starting an open task nobody has makes it yours.',
    'mcp.tools.update.held' => 'Started. You read this task and nothing written on it changed since, so it is not repeated here: task_overview gives it whole.',
    'mcp.tools.update.no_opener' => 'Don\'t block a task that nothing opens again, unless there\'s a good reason. Built, and only to be looked at? Set it to testing. Waits for a task, an answer or a time? Name that. Otherwise: whose decision does it wait for?',
    'mcp.tools.update.no_opener_named' => "Don't block without an opener unless there's a good reason. Built, only to be looked at? Set it to testing. Waits for a task, answer or time? Name it. Otherwise: whose decision does it wait for?\nName :record in waitsFor.",
    'mcp.tools.update.opens_when.description' => 'With blocked: all, the default, or any of what it waits for.',
    'mcp.tools.update.outcome.description' => 'What was done, when the status ends the task, or why it is cancelled.',
    'mcp.tools.update.reason.description' => 'With the status blocked: why it is blocked. Required.',
    'mcp.tools.update.status.description' => 'The new status.',
    'mcp.tools.update.task.description' => 'The id of the task.',
    'mcp.tools.update.title.description' => 'The new title.',
    'mcp.tools.update.until.description' => 'With blocked: the time it opens at, such as 2026-12-30T09:00:00+00:00.',
    'mcp.tools.update.waits_for.description' => 'With blocked: what it waits for, such as task:01J…, question:01J…, plan:01J…, process:01J…, agent:01J… (opens when it answers you, reports, or closes) or message:01J… (yours, asking for an answer). At most 10.',

    // ----------[ Menus ]----------

    'menus.reference_extension.add_to.text' => 'task :number',

    // ----------[ Model Log ]----------

    'model_log.line' => 'Reason for :model: :reason',

    // ----------[ Move Dialog ]----------

    'move_dialog.submit' => 'Move',
    'move_dialog.title' => 'Move task :task to',

    // ----------[ Navigation ]----------

    'navigation.label' => 'Tasks',
    'navigation.words' => 'work, to do',

    // ----------[ Needs User ]----------

    'needs_user.open' => 'Needs you',
    'needs_user.testing' => 'Ready for review',

    // ----------[ Old Tasks ]----------

    'old_tasks.choose' => 'Set projects',
    'old_tasks.chosen' => '{1} Project set for :count task|[2,*] Project set for :count tasks',
    'old_tasks.later' => 'Choose later',
    'old_tasks.none_chosen' => 'No task selected',
    'old_tasks.others' => 'Other tasks',
    'old_tasks.project' => 'Project for other tasks',
    'old_tasks.proposed' => 'Suggested projects',
    'old_tasks.proposed_hint' => 'Based on the project the agent worked in. Deselect any that are wrong.',
    'old_tasks.section' => 'Older tasks without a project',
    'old_tasks.submit' => 'Save projects',
    'old_tasks.title' => 'Set projects for older tasks',
    'old_tasks.undo' => 'Undo',
    'old_tasks.undo_tasks' => '{1} Undo project for :count task|[2,*] Undo projects for :count tasks',
    'old_tasks.waiting' => '{1} :count task without a project|[2,*] :count tasks without a project',
    'old_tasks.waiting_line' => 'Agents can’t start these until a project is set',

    // ----------[ Overview ]----------

    'overview.ended_elsewhere' => '- Task :number (task::id) ended while you ran on another program, :status: :title',
    'overview.ended_elsewhere_left_out' => '{1} - One more ended meanwhile: find it with tasks_index.|[2,*] - :count more ended meanwhile: find them with tasks_index.',
    'overview.focus' => 'Your task in focus',
    'overview.heading' => 'Your other tasks',
    'overview.in_other_projects' => '{1} - You have one more task in another project: read it with tasks_index.|[2,*] - You have :count more tasks in other projects: read them with tasks_index.',
    'overview.left_out' => '{1} - One more task of yours: find it with tasks_index.|[2,*] - :count more tasks of yours: find them with tasks_index.',
    'overview.of_nobody' => '{1} - One open task has no assignee: find it with tasks_index and owner:other, and start it to make it yours.|[2,*] - :count open tasks have no assignee: find them with tasks_index and owner:other, and start one to make it yours.',
    'overview.of_parent' => '- The agent that started you works on task :number: :title',
    'overview.of_parent_left_out' => '{1} - It works on one more: find it with tasks_index and owner:other.|[2,*] - It works on :count more: find them with tasks_index and owner:other.',
    'overview.of_started_agents' => '{1} - Your subagents still have one task: read it with tasks_index and owner:subagents.|[2,*] - Your subagents still have :count tasks: read them with tasks_index and owner:subagents.',
    'overview.task' => '- Task :number (task::id), :status: :title',

    // ----------[ Priority ]----------

    'priority.label.critical' => 'Critical',
    'priority.label.high' => 'High',
    'priority.label.low' => 'Low',
    'priority.label.normal' => 'Normal',

    // ----------[ Project ]----------

    'project.none' => 'No project',
    'project.unknown' => 'Choose a project',

    // ----------[ Project Part ]----------

    'project_part.count' => ':open open · :total total',
    'project_part.label' => 'Tasks',

    // ----------[ Project Records ]----------

    'project_records.question' => '{1} Move open task to|[2,*] Move :count open tasks to',

    // ----------[ Reader ]----------

    'reader.added' => 'Created',
    'reader.brief' => 'Brief',
    'reader.changed' => 'Updated',
    'reader.complexity' => 'Complexity',
    'reader.empty_log' => 'No log entries yet',
    'reader.important' => 'Important',
    'reader.important_only' => 'Important only',
    'reader.messages' => 'Related messages',
    'reader.priority' => 'Priority',
    'reader.waits' => 'Waiting for',

    // ----------[ Reader Cancel Reason ]----------

    'reader_cancel_reason' => 'Reason',

    // ----------[ Reader Log ]----------

    'reader_log' => 'Log',

    // ----------[ Reader Result ]----------

    'reader_result' => 'Result',

    // ----------[ Refused ]----------

    'refused.already_over' => 'There is nothing to wait for: :line.',
    'refused.blocked' => 'Task :number is blocked and needs an assignee. Clear the block first, or assign it.',
    'refused.chat_unavailable' => 'Chat unavailable',
    'refused.check_needs_automations' => 'Your profile does not let you set up automations, so it runs no check.',
    'refused.check_needs_chat' => 'Nothing was blocked: you share no chat where your user could approve the check.',
    'refused.check_needs_project' => 'Give the task a project: a check runs in it.',
    'refused.check_on_server_only' => 'A check runs only in a project in Docker. Wait for something else.',
    'refused.ended' => 'Task :number is done and cannot be changed to :status.',
    'refused.given_from_above' => 'Task :number was assigned to you, so you cannot reassign or delete it. Ask the agent that started you.',
    'refused.held_by_another' => 'Task :task is assigned to :holder.',
    'refused.needs_holder' => 'Task :number has no assignee. Only a user, or the agent that gave or made it, can assign it.',
    'refused.needs_reason' => 'Block task :number with a reason and with what opens it again.',
    'refused.no_check_folder' => 'Nothing can run that check here. Wait for something else.',
    'refused.not_open' => 'Task :number is :status. Only an open task can be taken.',
    'refused.only_users' => 'Only a user can choose the projects of older tasks.',
    'refused.other_project' => 'Task :task is for :project, and you do not work there now. An agent that works there can do it.',
    'refused.project_gone' => 'There is no such project.',
    'refused.project_in_use' => '{1} This project still has an open task. Only a user can delete it, and chooses where the task goes.|[2,*] This project still has :count open tasks. Only a user can delete it, and chooses where they go.',
    'refused.project_unknown' => 'The user has not chosen the project of task :number yet, so nobody can take it.',
    'refused.receiver_done' => ':name has finished and cannot get a task. Assign it to another agent.',
    'refused.receiver_gone' => 'There is no such agent or user.',
    'refused.start_first' => 'Task :number has no assignee. Start it first to change it.',
    'refused.strange_actor' => 'Only a user or an agent of this journal can change a task.',
    'refused.strange_started_agent' => ':name is a subagent of :parent. Assign the task to :parent, or to an agent of your own.',
    'refused.too_many_waits' => 'A task waits for at most :limit things.',
    'refused.message_asks_nothing' => 'Message :number asks for no answer. Send your question with requestsAnswer and wait for that one.',
    'refused.strange_message' => 'Message :number is not yours. Wait for one you wrote yourself with requestsAnswer.',
    'refused.unknown_wait' => 'You cannot wait for :wait: it is not there or not yours to see.',
    'refused.wait_circle' => 'Task :number cannot wait for a task that waits for it.',

    // ----------[ Resource ]----------

    'resource.action_notice' => 'Task :number updated',
    'resource.created_notice' => 'Task :number created',

    // ----------[ Scripting ]----------

    'scripting.task_created_payload.author_id' => 'Who created the task.',
    'scripting.task_created_payload.number' => 'The number of the task.',
    'scripting.task_created_payload.status' => 'The status of the task, such as Journal.Tasks.Enums.Status.Open.',
    'scripting.task_created_payload.title' => 'The title of the task.',

    // ----------[ Search ]----------

    'search.task' => 'Task',

    // ----------[ Settings ]----------

    'settings.agents_choose.description' => 'Agents pick their next task. When off, the journal starts tasks in order.',
    'settings.agents_choose.label' => 'Let agents choose tasks',
    'settings.edits_before_log.description' => 'After this many edits without a log entry, the agent is asked for one. If it keeps editing, its edits are blocked.',
    'settings.edits_before_log.label' => 'Require a log entry after',
    'settings.edits_before_log.unit' => 'edits',
    'settings.many_in_testing.description' => 'An agent with this many tasks in testing is reminded to test or complete them.',
    'settings.many_in_testing.label' => 'Testing reminder after',
    'settings.many_in_testing.unit' => 'tasks',
    'settings.many_started.description' => 'An agent with this many started tasks is reminded to complete them or move them to testing.',
    'settings.many_started.label' => 'Started task reminder after',
    'settings.many_started.unit' => 'tasks',
    'settings.offline_hours.description' => 'An agent that is offline this long loses its open and started tasks.',
    'settings.offline_hours.label' => 'Unassign tasks after',
    'settings.offline_hours.unit' => 'hours offline',
    'settings.tool_uses_before_reading.description' => 'An agent must read a task the journal starts for it within this many steps.',
    'settings.tool_uses_before_reading.label' => 'Read an assigned task within',
    'settings.tool_uses_before_reading.unit' => 'steps',

    // ----------[ Started Agent ]----------

    'started_agent.task' => 'Task :number',

    // ----------[ Status ]----------

    'status.group.ended' => 'Done',
    'status.label.blocked' => 'Blocked',
    'status.label.cancelled' => 'Cancelled',
    'status.label.completed' => 'Done',
    'status.label.open' => 'Open',
    'status.label.started' => 'Started',
    'status.label.testing' => 'Testing',

    // ----------[ Status Action ]----------

    'status_action.label.block' => 'Block',
    'status_action.label.cancel_task' => 'Cancel task',
    'status_action.label.finish_task' => 'Mark done',
    'status_action.label.open' => 'Unblock',
    'status_action.label.start' => 'Start',
    'status_action.outcome_label.reason' => 'Reason',
    'status_action.outcome_label.result' => 'Result',
    'status_action.outcome_placeholder.what_was_done' => 'What was done',
    'status_action.outcome_placeholder.why_it_is' => 'Reason for cancelling',

    // ----------[ Title ]----------

    'title' => 'Tasks',

    // ----------[ Waits ]----------

    'waits.agent.line' => 'Waiting for :name',
    'waits.agent.over' => ':name is done',
    'waits.agent_answered' => 'the agent answered',
    'waits.agent_done' => 'the agent is done',
    'waits.approval.about' => ':project · every :minutes min',
    'waits.approval.approve' => 'Approve',
    'waits.approval.declined' => 'Check denied',
    'waits.approval.ended_after_week' => 'Check expired after 7 days',
    'waits.approval.ended_agent_gone' => 'Check ended · Agent deleted',
    'waits.approval.ended_not_allowed' => 'Check ended · No longer allowed',
    'waits.approval.ended_removed' => 'Check removed',
    'waits.approval.needed' => 'Needs approval',
    'waits.approval.not_yours' => 'Waiting for another user’s approval',
    'waits.approval.off' => 'Check paused',
    'waits.approval.project_gone' => 'Project deleted',
    'waits.approval.scripts_change' => 'Scripts called by this command can change after approval.',
    'waits.approval.title' => 'Check for task :number',
    'waits.by_hand' => 'Start manually',
    'waits.check.line' => 'Waiting for a check',
    'waits.check.problem' => 'Check can’t run · :reason',
    'waits.check_passed' => 'the check passed',
    'waits.deleted' => 'what it waited for was deleted',
    'waits.message.answered' => 'the message was answered',
    'waits.message.chat_gone' => 'the chat of the message was deleted',
    'waits.message.line' => 'Waiting for an answer to message :number',
    'waits.message.over' => 'Message :number has no answer to wait for',
    'waits.message.taken_back' => 'the message was deleted',
    'waits.no_agent' => 'No agent online',
    'waits.opened' => 'Unblocked: :line.',
    'waits.process.line' => 'Waiting for process :number',
    'waits.process.over' => 'Process :number ended',
    'waits.stronger_model' => 'Needs a stronger model',
    'waits.takes_no_new' => 'Not accepting tasks',
    'waits.task.line' => 'Waiting for task :number',
    'waits.task.over' => 'Task :number is done',
    'waits.time.line' => 'Waiting until :time',
    'waits.time_came' => 'the time was reached',

    // ----------[ Triggers ]----------

    'triggers.task_completed' => 'Task done',
    'triggers.task_given' => 'Task assigned',
    'triggers.happenings.created' => 'Task created',
];
