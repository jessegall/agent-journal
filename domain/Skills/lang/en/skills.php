<?php

declare(strict_types=1);

return [
    // ----------[ Actions ]----------

    'actions.delete_question' => 'Delete this skill?',
    'actions.deleted' => 'Skill deleted',
    'actions.label' => 'New skill',

    // ----------[ Domain ]----------

    'domain.description' => 'Guides that agents read when a task needs them.',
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
    'frontend.triggers.change' => 'Edit',
    'frontend.triggers.elsewhere' => 'Changed elsewhere',
    'frontend.triggers.example' => 'Example',
    'frontend.triggers.heading' => 'Triggers',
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

    'from_skill.agents' => '{0} Not used by any agent yet|{1} Used by :count agent|[2,*] Used by :count agents',
    'from_skill.agents_label' => 'Agents',
    'from_skill.with_meta' => 'Skill :number · folder :folder',

    // ----------[ Instructions ]----------

    'instructions.replaced' => 'The project has its own skill at :path, so this agent does not get skill :number, :name.',

    // ----------[ Landing ]----------

    'landing.way_line' => 'Write a guide for agents',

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
    'mcp.tools.read.description' => 'Reads the instructions of one or more skills, each by id or name, and records you as their reader.',
    'mcp.tools.read.skill.description' => 'The id or name of the skill, such as Artifacts or journal-artifacts, or a list of them to read all with one call.',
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
    'refused.unknown_name' => 'No skill has the name ":name". skills_index lists them.',

    // ----------[ Requirement ]----------

    'requirement.label.make_optional' => 'Make optional',
    'requirement.label.make_required' => 'Make required',
    'requirement.state_label.optional' => 'Optional',
    'requirement.state_label.required' => 'Required',

    // ----------[ Resource ]----------

    'resource.action_notice' => ':name · :setting',
    'resource.created_notice' => 'Skill created',

    // ----------[ Settings ]----------

    'settings.description' => 'New agents must read their required skills within this many steps.',
    'settings.label' => 'Read required skills within',
    'settings.unit' => 'steps',

    // ----------[ Title ]----------

    'title' => 'Skills',

    // ----------[ Editor ]----------

    'editor.folder' => 'Folder',
    'editor.required' => 'Required for every agent',
    'editor.when_to_read' => 'When to use',
    'editor.when_to_read_placeholder' => 'Tasks this skill is for',

    // ----------[ Parts ]----------

    'parts.text' => 'Text',
    'parts.triggers' => 'Triggers',

    // ----------[ Search ]----------

    'search.skill' => 'Skill',
];
