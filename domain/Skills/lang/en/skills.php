<?php

declare(strict_types=1);

return [
    // ----------[ Actions ]----------

    'actions.delete_question' => 'Delete this skill?',
    'actions.deleted' => 'Skill deleted',
    'actions.label' => 'New skill',

    // ----------[ Domain ]----------

    'domain.description' => 'Teach agents how to do a kind of work, in guides they read when the work comes up.',
    'domain.title' => 'Skills',

    // ----------[ Empty Notice ]----------

    'empty_notice.text' => 'Instructions for agent work',
    'empty_notice.title' => 'No skills yet',

    // ----------[ Filters ]----------

    'filters.list.label.all' => 'All',
    'filters.list.label.required' => 'Required',

    // ----------[ From Skill ]----------

    'from_skill.agents' => '{0} No agent has it yet|{1} :count agent has it|[2,*] :count agents have it',
    'from_skill.agents_label' => 'Agents',
    'from_skill.with_meta' => 'Skill :number · folder :folder',

    // ----------[ Instructions ]----------

    'instructions.replaced' => 'The project has its own skill at :path, so this agent does not get skill :number, :name.',

    // ----------[ Landing ]----------

    'landing.way_line' => 'Teach agents how to do a job.',

    // ----------[ Mark ]----------

    'mark.inspect' => 'Inspect',
    'mark.read' => 'Skill loaded',
    'mark.read_group' => ':count skills loaded',

    // ----------[ Mcp ]----------

    'mcp.tools.create.body.description' => 'The instructions, in Markdown.',
    'mcp.tools.create.description.creates_a_skill' => 'Creates a skill with the next skill number.',
    'mcp.tools.create.description.when_to_read' => 'When to read it, in one line.',
    'mcp.tools.create.name.description' => 'The skill\'s short name.',
    'mcp.tools.create.required.description' => 'Whether every agent must read it before it uses its writing tools.',
    'mcp.tools.delete.description' => 'Deletes a skill.',
    'mcp.tools.delete.skill.description' => 'The id of the skill.',
    'mcp.tools.index.description' => 'Lists the skills a page at a time, newest first, with their id, number, name and description.',
    'mcp.tools.read.description' => 'Opens a skill and gives back its instructions, which records you as its reader.',
    'mcp.tools.read.skill.description' => 'The id of the skill.',
    'mcp.tools.update.body.description' => 'The instructions, in Markdown.',
    'mcp.tools.update.description.changes_a_skill' => 'Changes a skill; what is left out stays.',
    'mcp.tools.update.description.when_to_read' => 'When to read it, in one line.',
    'mcp.tools.update.name.description' => 'The skill\'s short name.',
    'mcp.tools.update.required.description' => 'Whether every agent must read it before it uses its writing tools.',
    'mcp.tools.update.skill.description' => 'The id of the skill.',

    // ----------[ Navigation ]----------

    'navigation.label' => 'Skills',

    // ----------[ Overview ]----------

    'overview.heading' => 'Skills to read first',
    'overview.required_skill' => '- Skill :number (:skill): read it with skills_read, id :id.',

    // ----------[ Shipped ]----------

    'shipped' => 'Shipped · can\'t be edited',

    // ----------[ Refused ]----------

    'refused.shipped' => ':name comes with the journal and cannot be changed or deleted.',
    'refused.folder_taken' => ':name would use the folder :folder, which :other uses already. Give it another name.',

    // ----------[ Requirement ]----------

    'requirement.label.make_optional' => 'Make optional',
    'requirement.label.make_required' => 'Make required',
    'requirement.state_label.optional' => 'Optional',
    'requirement.state_label.required' => 'Required',

    // ----------[ Resource ]----------

    'resource.action_notice' => ':name · :setting',
    'resource.created_notice' => 'Skill created',

    // ----------[ Settings ]----------

    'settings.description' => 'An agent must read the skills marked Required within this many steps of starting.',
    'settings.label' => 'Read required skills within',
    'settings.unit' => 'steps',

    // ----------[ Title ]----------

    'title' => 'Skills',

    // ----------[ Editor ]----------

    'editor.folder' => 'Folder',
    'editor.required' => 'Every agent must read it',
    'editor.when_to_read' => 'When to read it',
    'editor.when_to_read_placeholder' => 'When to read',
];
