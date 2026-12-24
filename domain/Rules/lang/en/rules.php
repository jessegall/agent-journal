<?php

declare(strict_types=1);

return [
    // ----------[ Action ]----------

    'action.deny_question' => 'Deny this rule? No agent will follow it.',
    'action.label.approve' => 'Approve',
    'action.label.deny' => 'Deny',

    // ----------[ Actions ]----------

    'actions.delete_question' => 'Delete this rule?',
    'actions.deleted' => 'Rule deleted',
    'actions.edit' => 'Edit rule',
    'actions.label' => 'New rule',
    'actions.saved' => 'Rule saved',
    'actions.text_label' => 'Rule',
    'actions.text_placeholder' => 'Rule',

    // ----------[ Addressed Record ]----------

    'addressed_record.open_label' => 'Open rule',

    // ----------[ Creation Forms ]----------

    'creation_forms.label' => 'Rule',
    'creation_forms.placeholder' => 'Rule',
    'creation_forms.submit' => 'Create rule',
    'creation_forms.title' => 'New rule',

    // ----------[ Domain ]----------

    'domain.description' => 'Write the standing rules every agent follows while it works.',
    'domain.title' => 'Rules',

    // ----------[ Empty Notice ]----------

    'empty_notice.text' => 'Standing instructions for agents',
    'empty_notice.title' => 'No rules yet',

    // ----------[ Filters ]----------

    'filters.list.label.active' => 'Active',
    'filters.list.label.all' => 'All',
    'filters.list.label.proposed' => 'Proposed',

    // ----------[ From Rule ]----------

    'from_rule.with_meta' => 'Rule :number',

    // ----------[ Landing ]----------

    'landing.way_line' => 'Set a rule for agents',

    // ----------[ List Item ]----------

    'list_item.from_rule.line' => 'Rule :number · :label',

    // ----------[ Mcp ]----------

    'mcp.tools.create.description' => 'Creates a rule with the next rule number.',
    'mcp.tools.create.text.description' => 'The instruction, in plain words.',
    'mcp.tools.delete.description' => 'Deletes a rule that does not hold yet; only a user deletes an active one.',
    'mcp.tools.delete.rule.description' => 'The id of the rule.',
    'mcp.tools.index.description' => 'Lists the rules a page at a time, newest first, with their id, number, text and status.',
    'mcp.tools.update.description' => 'Changes a proposed rule; what is left out stays. Only a user approves one or changes '
        .'an active one.',
    'mcp.tools.update.rule.description' => 'The id of the rule.',
    'mcp.tools.update.status.description' => 'The new status.',
    'mcp.tools.update.text.description' => 'The instruction, in plain words.',

    // ----------[ Navigation ]----------

    'navigation.label' => 'Rules',

    // ----------[ Overview ]----------

    'overview.heading' => 'Rules that hold',
    'overview.rule' => '- Rule :number (rule::id): :text',

    // ----------[ Refused ]----------

    'refused.ended' => 'Rule :number is closed and cannot be changed to :status.',
    'refused.only_users_approve' => 'Only a user approves rule :number. It does not hold until they do.',
    'refused.only_users_change' => 'Rule :number holds, so only a user changes or deletes it. Ask your user.',

    // ----------[ Resource ]----------

    'resource.action_notice' => 'Rule :number updated',
    'resource.created_notice' => 'Rule :number created',

    // ----------[ Status ]----------

    'status.label.active' => 'Active',
    'status.label.denied' => 'Denied',
    'status.label.proposed' => 'Proposed',

    // ----------[ Title ]----------

    'title' => 'Rules',
];
