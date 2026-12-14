<?php

declare(strict_types=1);

return [
    // ----------[ Card ]----------

    'card.from_plan.badge' => ':status · :progress',
    'card.from_plan.label' => 'Plan :number',

    // ----------[ Actions ]----------

    'actions.delete_question' => 'Delete this plan?',
    'actions.deleted' => 'Plan deleted.',

    // ----------[ Empty Notice ]----------

    'empty_notice.text' => 'A plan puts tasks in order, step by step toward one goal.',
    'empty_notice.title' => 'No plans yet',

    // ----------[ From Plan ]----------

    'from_plan.with_meta' => 'Plan :number',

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

    // ----------[ Navigation ]----------

    'navigation.label' => 'Plans',

    // ----------[ Phase ]----------

    'phase.heading' => 'Phase :position · :title',
    'phase.task_line_of.text' => 'Task :number · :title',

    // ----------[ Progress Line ]----------

    'progress_line.cancelled' => 'Cancelled',
    'progress_line.no_tasks' => 'No tasks',
    'progress_line.of_tasks_done' => ':finished_task_count of :task_count tasks done',

    // ----------[ Reader Progress ]----------

    'reader_progress' => 'Progress',

    // ----------[ Refused ]----------

    'refused.ended' => 'Plan :number is finished and cannot be changed to :status.',
    'refused.task_already_planned' => 'Task :task_id is already in plan :number.',
    'refused.task_not_planned' => 'Task :task_id is not in plan :number.',

    // ----------[ Resource ]----------

    'resource.action_notice' => 'Plan :number updated.',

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
];
