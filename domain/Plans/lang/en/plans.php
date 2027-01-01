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

    'card.from_plan.label' => 'Plan :number',

    // ----------[ Chat Panel ]----------

    'chat_panel.empty_notice.text' => 'Plans from this chat appear here',
    'chat_panel.empty_notice.title' => 'No plans yet',
    'chat_panel.label' => 'Plans',

    // ----------[ Creation Forms ]----------

    'creation_forms.label.brief' => 'Description',
    'creation_forms.label.title' => 'Title',
    'creation_forms.placeholder.brief' => 'Goal and acceptance criteria',
    'creation_forms.placeholder.title' => 'Plan title',
    'creation_forms.submit' => 'Create plan',
    'creation_forms.title' => 'New plan',

    // ----------[ Domain ]----------

    'domain.description' => 'Split larger work into phases and tasks that agents do step by step.',
    'domain.title' => 'Plans',

    // ----------[ Empty Notice ]----------

    'empty_notice.text' => 'Tasks grouped into phases',
    'empty_notice.title' => 'No plans yet',

    // ----------[ Filters ]----------

    'filters.list.label.all' => 'All',
    'filters.list.label.draft' => 'Draft',
    'filters.list.label.ended' => 'Done',
    'filters.list.label.started' => 'Started',

    // ----------[ Example ]----------

    'example.easter.brief' => 'What we bake for Easter, and from which day people can order it.',
    'example.easter.title' => 'Bread for Easter',
    'example.mill-street.brief' => 'A larger oven and room for a counter, without closing for a day.',
    'example.mill-street.phase_1.goal' => 'We can bake at Mill Street.',
    'example.mill-street.phase_1.task_1' => 'Place the oven',
    'example.mill-street.phase_1.task_2' => 'Have the power checked',
    'example.mill-street.phase_1.task_3' => 'Bake a first batch',
    'example.mill-street.phase_1.title' => 'Get the new place ready',
    'example.mill-street.phase_2.goal' => 'Customers find us at the new address.',
    'example.mill-street.phase_2.task_1' => 'Tell our customers',
    'example.mill-street.phase_2.task_2' => 'Move on a Sunday',
    'example.mill-street.phase_2.task_3' => 'Update the address on the site',
    'example.mill-street.phase_2.title' => 'Move',
    'example.mill-street.title' => 'Move the bakery to Mill Street',
    'example.web-shop.brief' => 'People order bread on their phone and pick it up. We start with one shop and what we bake every day.',
    'example.web-shop.phase_1.goal' => 'Customers see today’s bread and what it costs.',
    'example.web-shop.phase_1.task_1' => 'Add opening hours to the site',
    'example.web-shop.phase_1.task_2' => 'Show today’s bread',
    'example.web-shop.phase_1.task_3' => 'Add a price to every bread',
    'example.web-shop.phase_1.task_4' => 'Fix the order page on mobile',
    'example.web-shop.phase_1.title' => 'Show what we bake',
    'example.web-shop.phase_2.goal' => 'Customers can order and pay on their phone.',
    'example.web-shop.phase_2.task_1' => 'Accept card payments',
    'example.web-shop.phase_2.task_2' => 'Show which bread is sold out',
    'example.web-shop.phase_2.task_3' => 'Let customers choose a pick-up time',
    'example.web-shop.phase_2.title' => 'Take orders',
    'example.web-shop.phase_3.goal' => 'We hand out fifty orders on one Saturday.',
    'example.web-shop.phase_3.task_1' => 'Try one Saturday with regular customers',
    'example.web-shop.phase_3.task_2' => 'Hang a sign in the shop',
    'example.web-shop.phase_3.title' => 'Launch',
    'example.web-shop.title' => 'Open the web shop',
    'example.wedding-cakes.brief' => 'Couples ask for a cake by phone now. Let them ask on the site, with the date and the number of guests.',
    'example.wedding-cakes.phase_1.goal' => 'Couples see six cakes and what they cost.',
    'example.wedding-cakes.phase_1.task_1' => 'Take pictures of six cakes',
    'example.wedding-cakes.phase_1.task_2' => 'Write a price for each size',
    'example.wedding-cakes.phase_1.title' => 'Show the cakes',
    'example.wedding-cakes.phase_2.goal' => 'A request arrives with a date and the number of guests.',
    'example.wedding-cakes.phase_2.task_1' => 'Make the request form',
    'example.wedding-cakes.phase_2.task_2' => 'Hide fully booked days',
    'example.wedding-cakes.phase_2.title' => 'Accept requests',
    'example.wedding-cakes.title' => 'Take orders for wedding cakes',

    // ----------[ From Plan ]----------

    'from_plan.with_meta' => 'Plan :number',

    // ----------[ Landing ]----------

    'landing.awaiting_approval' => 'Needs approval',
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
    'navigation.words' => 'roadmap, phases',

    // ----------[ Overview ]----------

    'overview.ended_tasks' => '{1} 1 ended task, listed by plan_overview|[2,*] :count ended tasks, listed by plan_overview',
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
    'phase.task_line' => 'Task :number · :title',

    // ----------[ Phases ]----------

    'phases.show_tasks' => 'Show tasks',
    'phases.title' => 'Progress',

    // ----------[ Progress Line ]----------

    'progress_line.done' => ':done done · :total',
    'progress_line.no_tasks' => 'No tasks',
    'progress_line.with_status' => ':status · :progress',
    'progress_line.with_testing' => ':done done · :testing testing · :total',

    // ----------[ Reader ]----------

    'reader.brief' => 'Description',

    // ----------[ Refused ]----------

    'refused.approval_giver_gone' => 'The user who approved this was deleted. Ask another user to approve the plan.',
    'refused.approval_not_for_agent' => 'This agent can’t work on the record that was approved. Name an agent that can.',
    'refused.approval_of_another_record' => 'This approval is for another record. Ask the user to approve the plan.',
    'refused.approval_record_missing' => 'This record does not exist, so it can’t be approved.',
    'refused.approval_unknown' => 'Approval not found.',
    'refused.approval_used' => 'This approval belongs to another plan, or to none yet. Ask the user to approve this plan.',
    'refused.approval_withdrawn' => 'This approval was withdrawn. Ask the user to approve the plan.',
    'refused.only_users_decide' => 'Only a signed-in user can approve, by their own action. Never an agent, a job or an automation.',
    'refused.only_users_take_back' => 'Only a user, a job or an automation can withdraw an approval. Never an agent.',
    'refused.ended' => 'Plan :number is done and cannot be changed to :status.',
    'refused.no_such_step' => 'Plan :number is :status and cannot become :next. A plan goes from draft to awaiting approval; a user approves it, and it starts with its first task.',
    'refused.not_approved' => 'This task belongs to plan :number, which is not approved yet.',
    'refused.not_draft' => 'Plan :number is :status and cannot be changed now. Set it back to draft first; it then needs approval again.',
    'refused.only_users_approve' => 'Only a user can approve plan :number. Wait for the approval before you start its tasks.',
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
    'status.label.awaiting_approval' => 'Needs approval',
    'status.label.cancelled' => 'Cancelled',
    'status.label.completed' => 'Done',
    'status.label.draft' => 'Draft',
    'status.label.started' => 'Started',

    // ----------[ Task Priority ]----------

    'task_priority.decider' => 'Plan :number',
    'task_priority.line' => 'Order set by plan',

    // ----------[ Status Action ]----------

    'status_action.cancel_question' => 'Cancel this plan? Its tasks are kept.',
    'status_action.label.approve' => 'Approve',
    'status_action.label.back_to_draft' => 'Back to draft',
    'status_action.label.cancel_plan' => 'Cancel plan',
    'status_action.label.finish' => 'Mark done',

    // ----------[ Title ]----------

    'title' => 'Plans',

    // ----------[ Task Wait ]----------

    'task_wait.approve' => 'Approve',
    'task_wait.line' => 'Waiting for plan :number',
    'task_wait.over' => 'Plan :number is done',

    // ----------[ Yes ]----------

    'yes.approved_ahead_by' => 'Pre-approved by :name',
    'yes.taken_back' => 'Withdrawn',
    'yes.with' => 'Related to',

    // ----------[ Search ]----------

    'search.plan' => 'Plan',

    // ----------[ Triggers ]----------

    'triggers.happenings.completed' => 'Plan done',
];
