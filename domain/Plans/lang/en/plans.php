<?php

declare(strict_types=1);

return [
    // ----------[ Domain ]----------

    'domain.description' => 'Order larger work into phases and tasks that agents follow step by step.',
    'domain.title' => 'Plans',

    // ----------[ Card ]----------

    'card.from_plan.done' => '{0} No tasks done yet|{1} :count task done|[2,*] :count tasks done',
    'card.from_plan.label' => 'Plan :number',
    'card.from_plan.progress' => ':finished of :total tasks',

    // ----------[ Actions ]----------

    'actions.delete_question' => 'Delete this plan?',
    'actions.deleted' => 'Plan deleted.',
    'actions.label' => 'New plan',
    'actions.show_tasks' => 'Show tasks',

    // ----------[ Comments ]----------

    'comments.read_by' => ':name reads it while it works on this plan.',
    'comments.read_by_none' => 'No agent works on this plan, so none is told of it.',

    // ----------[ Creation Forms ]----------

    'creation_forms.label.brief' => 'Brief',
    'creation_forms.label.title' => 'Title',
    'creation_forms.placeholder.brief' => 'The goal, and how you know it is reached',
    'creation_forms.placeholder.title' => 'What the plan is for',
    'creation_forms.submit' => 'Create plan',
    'creation_forms.title' => 'New plan',

    // ----------[ Empty Notice ]----------

    'empty_notice.text' => 'A plan puts tasks in order, step by step toward one goal.',
    'empty_notice.title' => 'No plans yet',

    // ----------[ From Plan ]----------

    'from_plan.with_meta' => 'Plan :number',

    // ----------[ Landing ]----------

    'landing.drafts' => 'Drafts',
    'landing.ended' => 'Ended',
    'landing.line' => '{0} :started started|{1} :started started · 1 draft|[2,*] :started started · :count drafts',
    'landing.open' => 'Open',
    'landing.plan_line' => 'Plan :number · :progress',
    'landing.started' => 'Started',
    'landing.write.label' => 'Write a plan',
    'landing.write.line' => 'Put the tasks toward one goal in order, phase by phase.',

    // ----------[ Mark ]----------

    'mark.created' => 'Plan created',
    'mark.created_group' => ':count plans created',

    // ----------[ Phases ]----------

    'phases.show_tasks' => 'Show tasks',
    'phases.title' => 'Progress',

    // ----------[ List Item ]----------

    'list_item.from_plan.label' => 'Plan :number · :title',

    // ----------[ Mcp ]----------

    'mcp.tools.add_phase_task.description' => 'Adds a task at a phase\'s end.',
    'mcp.tools.add_phase_task.phase.description' => 'The id of the phase.',
    'mcp.tools.add_phase_task.plan.description' => 'The id of the plan.',
    'mcp.tools.add_phase_task.task.description' => 'The id of the task.',
    'mcp.tools.create.brief.description' => 'What the plan reaches and why.',
    'mcp.tools.create.description' => 'Creates a draft plan with the next plan number.',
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
    'mcp.tools.remove_task.description' => 'Takes a task out of a plan.',
    'mcp.tools.remove_task.plan.description' => 'The id of the plan.',
    'mcp.tools.remove_task.task.description' => 'The id of the task.',
    'mcp.tools.update.brief.description' => 'The new brief.',
    'mcp.tools.update.description' => 'Changes a plan\'s title, brief or status; what is left out stays.',
    'mcp.tools.update.plan.description' => 'The id of the plan.',
    'mcp.tools.update.status.description' => 'The new status.',
    'mcp.tools.update.title.description' => 'The new title.',
    'mcp.tools.index.description' => 'Lists the plans a page at a time, newest first, with their id, number, title and status.',

    // ----------[ Navigation ]----------

    'navigation.label' => 'Plans',

    // ----------[ Phase ]----------

    'phase.add_task' => 'Add task',
    'phase.add_task_form.submit' => 'Add',
    'phase.add_task_form.task' => 'Task',
    'phase.add_task_form.title' => 'Add a task to :title',
    'phase.label' => 'Phase :position',
    'phase.label_now' => 'Phase :position · now',
    'phase.progress' => ':done of :total done',
    'phase.task_line_of.text' => 'Task :number · :title',

    // ----------[ Progress Line ]----------

    'progress_line.cancelled' => 'Cancelled',
    'progress_line.no_tasks' => 'No tasks',
    'progress_line.of_tasks_done' => ':finished_task_count of :task_count tasks done',

    // ----------[ Refused ]----------

    'refused.ended' => 'Plan :number is finished and cannot be changed to :status.',
    'refused.task_already_planned' => 'Task :task_id is already in plan :number.',
    'refused.task_not_planned' => 'Task :task_id is not in plan :number.',

    // ----------[ Resource ]----------

    'resource.action_notice' => 'Plan :number updated.',
    'resource.created_notice' => 'Plan :number created.',

    // ----------[ Status ]----------

    'status.label.cancelled' => 'Cancelled',
    'status.label.completed' => 'Completed',
    'status.label.draft' => 'Draft',
    'status.label.started' => 'Started',

    // ----------[ Status Action ]----------

    'status_action.cancel_question' => 'Cancel this plan? Its tasks stay.',
    'status_action.label.cancel_plan' => 'Cancel plan',
    'status_action.label.finish' => 'Finish',
    'status_action.label.start' => 'Start',

    // ----------[ Title ]----------

    'title' => 'Plans',

    // ----------[ Scripting ]----------

    'scripting.plan_completed_payload.number' => 'The number of the plan.',
    'scripting.plan_completed_payload.title' => 'The title of the plan.',

    // ----------[ Addressed Record ]----------

    'addressed_record.open_label' => 'Open plan',

    // ----------[ Filters ]----------

    'filters.list.label.all' => 'All',
    'filters.list.label.draft' => 'Draft',
    'filters.list.label.ended' => 'Ended',
    'filters.list.label.started' => 'Started',

    // ----------[ Reader ]----------

    'reader.brief' => 'Brief',

    // ----------[ Chat Panel ]----------

    'chat_panel.label' => 'Plans',
    'chat_panel.empty_notice.title' => 'No plans here',
    'chat_panel.empty_notice.text' => 'Plans docked or named in this chat show here.',
];
