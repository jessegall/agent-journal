<?php

declare(strict_types=1);

return [
    // ----------[ Actions ]----------

    'actions.delete_question' => 'Delete this plan?',
    'actions.deleted' => 'Plan deleted',
    'actions.label' => 'New plan',
    'actions.show_tasks' => 'Show tasks',

    // ----------[ Addressed Record ]----------

    'addressed_record.open_label' => 'Open plan',

    // ----------[ Card ]----------

    'card.from_plan.done' => '{0} No tasks done yet|{1} :count task done|[2,*] :count tasks done',
    'card.from_plan.label' => 'Plan :number',
    'card.from_plan.progress' => ':finished of :total tasks',

    // ----------[ Chat Panel ]----------

    'chat_panel.empty_notice.text' => 'Plans in this chat',
    'chat_panel.empty_notice.title' => 'No plans here',
    'chat_panel.label' => 'Plans',

    // ----------[ Creation Forms ]----------

    'creation_forms.label.brief' => 'Brief',
    'creation_forms.label.title' => 'Title',
    'creation_forms.placeholder.brief' => 'Goal and success criteria',
    'creation_forms.placeholder.title' => 'Plan title',
    'creation_forms.submit' => 'Create plan',
    'creation_forms.title' => 'New plan',

    // ----------[ Domain ]----------

    'domain.description' => 'Split larger work into phases and tasks that agents do step by step.',
    'domain.title' => 'Plans',

    // ----------[ Empty Notice ]----------

    'empty_notice.text' => 'Tasks arranged by goal',
    'empty_notice.title' => 'No plans yet',

    // ----------[ Filters ]----------

    'filters.list.label.all' => 'All',
    'filters.list.label.draft' => 'Draft',
    'filters.list.label.ended' => 'Done',
    'filters.list.label.started' => 'Started',

    // ----------[ From Plan ]----------

    'from_plan.with_meta' => 'Plan :number',

    // ----------[ Landing ]----------

    'landing.awaiting_approval' => 'Awaiting approval',
    'landing.count' => '{1} :count plan|[2,*] :count plans',
    'landing.drafts' => 'Drafts',
    'landing.ended' => 'Done',
    'landing.line' => '{0} :started started|{1} :started started · 1 draft|[2,*] :started started · :count drafts',
    'landing.open' => 'Open',
    'landing.plan_line' => 'Plan :number · :progress',
    'landing.started' => 'Started',
    'landing.write.label' => 'New plan',
    'landing.write.line' => 'Organize tasks into phases',

    // ----------[ List Item ]----------

    'list_item.from_plan.label' => 'Plan :number · :title',

    // ----------[ Mark ]----------

    'mark.created' => 'Plan created',
    'mark.created_group' => ':count plans created',

    // ----------[ Mcp ]----------

    'mcp.tools.add_phase_task.description' => 'Adds a task at a phase\'s end.',
    'mcp.tools.add_phase_task.phase.description' => 'The id of the phase.',
    'mcp.tools.add_phase_task.plan.description' => 'The id of the plan.',
    'mcp.tools.add_phase_task.task.description' => 'The id of the task.',
    'mcp.tools.create.brief.description' => 'What the plan reaches and why.',
    'mcp.tools.create.description' => 'Creates a draft plan with the next plan number.',
    'mcp.tools.create.messages.description' => 'The ids of the messages the plan comes from, such as the one that asks for it: the plan\'s overview shows them whole.',
    'mcp.tools.create.title.description' => 'The goal, in one line.',
    'mcp.tools.create_phase.description' => 'Creates a phase at a plan\'s end.',
    'mcp.tools.create_phase.goal.description' => 'What is true when the phase is done.',
    'mcp.tools.create_phase.plan.description' => 'The id of the plan.',
    'mcp.tools.create_phase.title.description' => 'What the phase does, in one line.',
    'mcp.tools.delete.description' => 'Deletes a plan with its phases.',
    'mcp.tools.delete.plan.description' => 'The id of the plan.',
    'mcp.tools.delete_phase.description' => 'Deletes a phase; its tasks leave the plan.',
    'mcp.tools.delete_phase.phase.description' => 'The id of the phase.',
    'mcp.tools.delete_phase.plan.description' => 'The id of the plan.',
    'mcp.tools.index.description' => 'Lists the plans a page at a time, newest first, with their id, number, title and status.',
    'mcp.tools.overview.description' => 'Reads one plan whole: its brief, status and progress, every comment on it, and its phases with the title and status of each task, also those done or in testing.',
    'mcp.tools.overview.done' => 'Read a plan',
    'mcp.tools.overview.plan.description' => 'The id of the plan.',
    'mcp.tools.remove_task.description' => 'Takes a task out of a plan.',
    'mcp.tools.remove_task.plan.description' => 'The id of the plan.',
    'mcp.tools.remove_task.task.description' => 'The id of the task.',
    'mcp.tools.update.brief.description' => 'The new brief.',
    'mcp.tools.update.description' => 'Changes a plan\'s title, brief or status; what is left out stays.',
    'mcp.tools.update.plan.description' => 'The id of the plan.',
    'mcp.tools.update.status.description' => 'The new status: awaiting once the plan is ready for the user, draft to change it again, completed or cancelled. Only a user approves, and it starts by itself with its first task.',
    'mcp.tools.update.title.description' => 'The new title.',

    // ----------[ Navigation ]----------

    'navigation.label' => 'Plans',

    // ----------[ Overview ]----------

    'overview.heading' => 'Your other plans',
    'overview.left_out' => '{1} - One more plan: find it with plans_index.|[2,*] - :count more plans: find them with plans_index.',
    'overview.plan' => '- Plan :number (plan::id), :status: :title',
    'overview.worked_on' => 'Your plan',

    // ----------[ Phase ]----------

    'phase.add_task' => 'Add task',
    'phase.add_task_form.none_found' => 'No matches',
    'phase.add_task_form.search' => 'Search',
    'phase.add_task_form.submit' => 'Add',
    'phase.add_task_form.task' => 'Task',
    'phase.add_task_form.title' => 'Add a task to :title',
    'phase.label' => 'Phase :position',
    'phase.label_now' => 'Phase :position · Current',
    'phase.progress' => ':done of :total done',
    'phase.task_line' => 'Task :number · :title',

    // ----------[ Phases ]----------

    'phases.show_tasks' => 'Show tasks',
    'phases.title' => 'Progress',

    // ----------[ Progress Line ]----------

    'progress_line.cancelled' => 'Cancelled',
    'progress_line.no_tasks' => 'No tasks',
    'progress_line.of_tasks_done' => ':finished_task_count of :task_count tasks done',
    'progress_line.testing' => ':count in testing',
    'progress_line.with_status' => ':status · :progress',

    // ----------[ Reader ]----------

    'reader.brief' => 'Brief',

    // ----------[ Refused ]----------

    'refused.ended' => 'Plan :number is done and cannot be changed to :status.',
    'refused.no_such_step' => 'Plan :number is :status and cannot become :next. A plan goes from draft to awaiting approval; a user approves it, and it starts with its first task.',
    'refused.not_approved' => 'This task belongs to plan :number, which is not approved yet.',
    'refused.not_draft' => 'Plan :number is :status and cannot be changed now. Set it back to draft first; it then needs approval again.',
    'refused.only_users_approve' => 'Only a user approves plan :number. Wait for the approval before you start its tasks.',
    'refused.task_already_planned' => 'Task :task_id is already in plan :number.',
    'refused.task_not_planned' => 'Task :task_id is not in plan :number.',

    // ----------[ Resource ]----------

    'resource.action_notice' => 'Plan :number updated',
    'resource.created_notice' => 'Plan :number created',

    // ----------[ Scripting ]----------

    'scripting.plan_completed_payload.number' => 'The number of the plan.',
    'scripting.plan_completed_payload.title' => 'The title of the plan.',

    // ----------[ Status ]----------

    'status.group.ended' => 'Done',
    'status.label.approved' => 'Approved',
    'status.label.awaiting_approval' => 'Awaiting approval',
    'status.label.cancelled' => 'Cancelled',
    'status.label.completed' => 'Done',
    'status.label.draft' => 'Draft',
    'status.label.started' => 'Started',

    // ----------[ Task Priority ]----------

    'task_priority.decider' => 'Plan :number',
    'task_priority.line' => 'The plan decides the order of this task.',

    // ----------[ Status Action ]----------

    'status_action.cancel_question' => 'Cancel this plan? Its tasks stay.',
    'status_action.label.approve' => 'Approve',
    'status_action.label.back_to_draft' => 'Back to draft',
    'status_action.label.cancel_plan' => 'Cancel plan',
    'status_action.label.finish' => 'Mark done',

    // ----------[ Title ]----------

    'title' => 'Plans',

    // ----------[ Task Wait ]----------

    'task_wait.approve' => 'Approve',
    'task_wait.line' => 'Waits for plan :number',
    'task_wait.over' => 'Plan :number ended',

    // ----------[ Search ]----------

    'search.plan' => 'Plan',
];
