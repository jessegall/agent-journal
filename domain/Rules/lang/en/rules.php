<?php

declare(strict_types=1);

return [
    // ----------[ Domain ]----------

    'domain.description' => 'Write the standing rules every agent follows while it works.',
    'domain.title' => 'Rules',

    // ----------[ Action ]----------

    'action.deny_question' => 'Deny this rule? No agent will follow it.',
    'action.label.approve' => 'Approve',
    'action.label.deny' => 'Deny',

    // ----------[ Actions ]----------

    'actions.delete_question' => 'Delete this rule?',
    'actions.deleted' => 'Rule deleted.',
    'actions.edit' => 'Edit rule',
    'actions.save' => 'Save',
    'actions.saved' => 'Rule saved.',
    'actions.text_label' => 'Rule',
    'actions.text_placeholder' => 'What agents should always do',
    'actions.label' => 'New rule',

    // ----------[ Creation Forms ]----------

    'creation_forms.label' => 'Rule',
    'creation_forms.placeholder' => 'What every agent must follow',
    'creation_forms.submit' => 'Create rule',
    'creation_forms.title' => 'New rule',

    // ----------[ Empty Notice ]----------

    'empty_notice.text' => 'A rule is a standing instruction all your agents follow.',
    'empty_notice.title' => 'No rules yet',

    // ----------[ From Rule ]----------

    'from_rule.with_meta' => 'Rule :number',

    // ----------[ List Item ]----------

    'list_item.from_rule.line' => 'Rule :number · :label',

    // ----------[ Mcp ]----------

    'mcp.tools.create.description' => 'Creates a rule with the next rule number.',
    'mcp.tools.create.text.description' => 'The instruction, in plain words.',
    'mcp.tools.delete.description' => 'Deletes a rule.',
    'mcp.tools.delete.rule.description' => 'The number of the rule.',
    'mcp.tools.update.description' => 'Changes a rule; what is left out stays.',
    'mcp.tools.update.rule.description' => 'The number of the rule.',
    'mcp.tools.update.status.description' => 'The new status.',
    'mcp.tools.update.text.description' => 'The instruction, in plain words.',
    'mcp.tools.index.description' => 'Lists the rules a page at a time, newest first, with their number, text and status.',

    // ----------[ Navigation ]----------

    'navigation.label' => 'Rules',

    // ----------[ Refused ]----------

    'refused.ended' => 'Rule :number is closed and cannot be changed to :status.',

    // ----------[ Resource ]----------

    'resource.action_notice' => 'Rule :number updated.',
    'resource.created_notice' => 'Rule :number created.',

    // ----------[ Status ]----------

    'status.label.active' => 'Active',
    'status.label.denied' => 'Denied',
    'status.label.proposed' => 'Proposed',

    // ----------[ Title ]----------

    'title' => 'Rules',

    // ----------[ To Context Line ]----------

    'to_context_line.text' => 'Rule :number: :text',

    // ----------[ Landing ]----------

    'landing.way_line' => 'Set a standing instruction that agents follow.',

    // ----------[ Mark ]----------

    'mark.request' => 'Rule request',

    // ----------[ Addressed Record ]----------

    'addressed_record.open_label' => 'Open rule',

    // ----------[ Filters ]----------

    'filters.list.label.all' => 'All',
    'filters.list.label.active' => 'Active',
    'filters.list.label.proposed' => 'Proposed',
];
