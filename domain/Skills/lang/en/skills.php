<?php

declare(strict_types=1);

return [
    // ----------[ Domain ]----------

    'domain.description' => 'Teach agents how to do a kind of work, in guides they read when the work comes up.',
    'domain.title' => 'Skills',

    // ----------[ Actions ]----------

    'actions.delete_question' => 'Delete this skill?',
    'actions.deleted' => 'Skill deleted.',
    'actions.edit' => 'Edit',
    'actions.saved' => 'Skill saved.',
    'actions.label' => 'New skill',

    // ----------[ Form ]----------

    'form.edit_submit' => 'Save',
    'form.edit_title' => 'Edit skill',

    // ----------[ Creation Forms ]----------

    'creation_forms.label.description' => 'Description',
    'creation_forms.label.name' => 'Name',
    'creation_forms.label.skill' => 'Skill',
    'creation_forms.placeholder.what_the_agent' => 'Instructions for the agent',
    'creation_forms.placeholder.what_the_skill' => 'Skill name',
    'creation_forms.placeholder.when_an_agent' => 'When an agent should read it',
    'creation_forms.submit' => 'Create skill',
    'creation_forms.title' => 'New skill',

    // ----------[ Empty Notice ]----------

    'empty_notice.text' => 'A skill tells an agent how to do one kind of work.',
    'empty_notice.title' => 'No skills yet',

    // ----------[ From Skill ]----------

    'from_skill.with_meta' => 'Skill :number · folder :folder',
    'from_skill.agents' => '{0} No agent has it yet|{1} :count agent has it|[2,*] :count agents have it',
    'from_skill.agents_label' => 'Agents',

    // ----------[ Instructions ]----------

    'instructions.replaced' => 'The project has its own skill at :path, so this agent does not get skill :number, :name.',

    // ----------[ Mcp ]----------

    'mcp.tools.create.body.description' => 'The instructions, in Markdown.',
    'mcp.tools.create.description.creates_a_skill' => 'Creates a skill with the next skill number.',
    'mcp.tools.create.description.when_to_read' => 'When to read it, in one line.',
    'mcp.tools.create.name.description' => 'The skill\'s short name.',
    'mcp.tools.create.required.description' => 'Whether every agent must read it before it uses its writing tools.',
    'mcp.tools.delete.description' => 'Deletes a skill.',
    'mcp.tools.delete.skill.description' => 'The number of the skill.',
    'mcp.tools.read.description' => 'Opens a skill and gives back its instructions, which records you as its reader.',
    'mcp.tools.read.skill.description' => 'The number of the skill.',
    'mcp.tools.update.body.description' => 'The instructions, in Markdown.',
    'mcp.tools.update.description.changes_a_skill' => 'Changes a skill; what is left out stays.',
    'mcp.tools.update.description.when_to_read' => 'When to read it, in one line.',
    'mcp.tools.update.name.description' => 'The skill\'s short name.',
    'mcp.tools.update.required.description' => 'Whether every agent must read it before it uses its writing tools.',
    'mcp.tools.update.skill.description' => 'The number of the skill.',
    'mcp.tools.index.description' => 'Lists the skills a page at a time, newest first, with their number, name and description.',

    // ----------[ Navigation ]----------

    'navigation.label' => 'Skills',

    // ----------[ Requirement ]----------

    'requirement.label.make_optional' => 'Make optional',
    'requirement.label.make_required' => 'Make required',
    'requirement.state_label.optional' => 'Optional',
    'requirement.state_label.required' => 'Required',

    // ----------[ Resource ]----------

    'resource.action_notice' => ':name is :setting.',
    'resource.created_notice' => 'Skill created.',

    // ----------[ Settings ]----------

    'settings.description' => 'An agent must read the skills marked Required within this many steps of starting.',
    'settings.label' => 'Read required skills within',
    'settings.unit' => 'steps',

    // ----------[ States ]----------

    'states.root.on_session_started.text' => 'Skill :number (:skill) is required: read it with skills_read, id :id.',
    'states.root.refusal' => 'A skill you must read is waiting: read it with skills_read before you go on.',

    // ----------[ Title ]----------

    'title' => 'Skills',

    // ----------[ Refused ]----------

    'refused.folder_taken' => ':name would use the folder :folder, which :other uses already. Give it another name.',

    // ----------[ Landing ]----------

    'landing.way_line' => 'Teach agents how to do a job.',

    // ----------[ Mark ]----------

    'mark.inspect' => 'Inspect',
    'mark.read' => 'Read a skill',
    'mark.request' => 'Skill request',

    // ----------[ Filters ]----------

    'filters.list.label.all' => 'All',
    'filters.list.label.required' => 'Required',
];
