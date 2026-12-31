<?php

declare(strict_types=1);

return [
    // ----------[ Actions ]----------

    'actions.delete_question' => 'Delete this skill?',
    'actions.deleted' => 'Skill deleted',
    'actions.label' => 'New skill',

    // ----------[ Domain ]----------

    'domain.description' => 'Teach agents how to do a kind of work, with guides they read when needed.',
    'domain.title' => 'Skills',

    // ----------[ Empty Notice ]----------

    'empty_notice.text' => 'Guides for agent work',
    'empty_notice.title' => 'No skills yet',

    // ----------[ Filters ]----------

    'filters.list.label.all' => 'All',
    'filters.list.label.changed' => 'Changed',
    'filters.list.label.removed' => 'Removed',
    'filters.list.label.required' => 'Required',

    // ----------[ Frontend ]----------

    'frontend.triggers.add' => 'Add trigger',
    'frontend.triggers.already' => 'Already read at start',
    'frontend.triggers.at_start' => 'At session start',
    'frontend.triggers.built_in' => 'Built-in',
    'frontend.triggers.change' => 'Change',
    'frontend.triggers.elsewhere' => 'Changed elsewhere',
    'frontend.triggers.example' => 'Example',
    'frontend.triggers.heading' => 'Read this skill when…',
    'frontend.triggers.only' => 'Only :name',
    'frontend.triggers.original' => 'Original',
    'frontend.triggers.reload' => 'Reload',
    'frontend.triggers.restore' => 'Restore triggers',
    'frontend.triggers.share' => 'Share',
    'frontend.triggers.show_original' => 'Show original',
    'frontend.triggers.removed' => 'Trigger removed',
    'frontend.triggers.undo' => 'Undo',
    'frontend.triggers.unavailable' => 'Unavailable',

    // ----------[ From Skill ]----------

    'from_skill.agents' => '{0} No agent has it yet|{1} :count agent has it|[2,*] :count agents have it',
    'from_skill.agents_label' => 'Agents',
    'from_skill.with_meta' => 'Skill :number · folder :folder',

    // ----------[ Instructions ]----------

    'instructions.replaced' => 'The project has its own skill at :path, so this agent does not get skill :number, :name.',

    // ----------[ Landing ]----------

    'landing.way_line' => 'Teach agents a job',

    // ----------[ Notices ]----------

    'notices.because_word' => '“:word” in a message',

    // ----------[ Mark ]----------

    'mark.inspect' => 'Open',
    'mark.read' => 'Skill read',
    'mark.read_group' => ':count skills read',

    // ----------[ Mcp ]----------

    'mcp.tools.create.body.description' => 'The instructions, in Markdown.',
    'mcp.tools.create.description.creates_a_skill' => 'Creates a skill with the next skill number.',
    'mcp.tools.create.description.when_to_read' => 'When to read it, in one line.',
    'mcp.tools.create.name.description' => 'The skill\'s short name.',
    'mcp.tools.create.triggers.description' => 'When you must read it. Each row is enough on its own, and holds for you.',
    'mcp.tools.delete.description' => 'Deletes a skill.',
    'mcp.tools.delete.skill.description' => 'The id of the skill.',
    'mcp.tools.index.description' => 'Lists the skills a page at a time, newest first, with their id, number, name and description.',
    'mcp.tools.read.description' => 'Opens one or more skills and gives back their instructions, which records you as their reader.',
    'mcp.tools.read.skill.description' => 'The id of the skill, or a list of ids to read them all with one call.',
    'mcp.tools.update.body.description' => 'The instructions, in Markdown.',
    'mcp.tools.update.description.changes_a_skill' => 'Changes a skill; what is left out stays.',
    'mcp.tools.update.description.when_to_read' => 'When to read it, in one line.',
    'mcp.tools.update.name.description' => 'The skill\'s short name.',
    'mcp.tools.update.skill.description' => 'The id of the skill.',
    'mcp.tools.update.triggers.description' => 'The whole new list of when you must read it. An empty list removes yours.',

    // ----------[ Navigation ]----------

    'navigation.label' => 'Skills',
    'navigation.words' => 'how to',

    // ----------[ Overview ]----------

    'overview.heading' => 'Skills to read first, all in one call of skills_read',
    'overview.required_skill' => '- Skill :number (:skill): id :id.',

    // ----------[ Shipped ]----------

    'shipped' => 'Built-in',

    // ----------[ Refused ]----------

    'refused.folder_taken' => ':name would use the folder :folder, which :other already uses. Give it another name.',
    'refused.triggers_changed' => 'Changed elsewhere',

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
    'editor.required' => 'Required for every agent',
    'editor.when_to_read' => 'When to read it',
    'editor.when_to_read_placeholder' => 'When to read',

    // ----------[ Parts ]----------

    'parts.text' => 'Text',
    'parts.triggers' => 'Triggers',

    // ----------[ Search ]----------

    'search.skill' => 'Skill',
];
