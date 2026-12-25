<?php

declare(strict_types=1);

return [
    // ----------[ Domain ]----------

    'domain.description' => 'Write the standing instructions every agent reads when it starts working for you.',
    'domain.title' => 'Instructions',

    // ----------[ Mcp ]----------

    'mcp.tools.create.description' => 'Writes an instruction every agent follows once your user approved it. Look in instructions_index first whether there is one already.',
    'mcp.tools.create.name' => 'A short title; without one the first words of the text stand for it.',
    'mcp.tools.create.body' => 'The instructions, in Markdown.',
    'mcp.tools.create.enabled' => 'Whether agents read it; on when left out.',
    'mcp.tools.index.description' => 'Lists the instructions a page at a time, newest first, with their id, number, title, text and status.',
    'mcp.tools.update.description' => 'Changes an instruction; what is left out stays. A change of an active one waits beside it until your user approves it.',
    'mcp.tools.update.instruction' => 'The id of the piece.',
    'mcp.tools.update.name' => 'The short name of the piece.',
    'mcp.tools.update.body' => 'The instructions, in Markdown.',
    'mcp.tools.update.enabled' => 'Whether agents read it.',
    'mcp.tools.delete.description' => 'Deletes an instruction no agent follows yet; only a user deletes an active one.',
    'mcp.tools.delete.instruction' => 'The id of the piece.',

    // ----------[ Title ]----------

    'title' => 'Instructions',

    // ----------[ Navigation ]----------

    'navigation.label' => 'Instructions',

    // ----------[ Empty Notice ]----------

    'empty_notice.title' => 'No instructions yet',
    'empty_notice.text' => 'Instructions for all agents',

    // ----------[ Actions ]----------

    'actions.approve' => 'Approve',
    'actions.label' => 'New instructions',
    'actions.refuse' => 'Refuse',
    'actions.refuse_question' => 'Refuse this instruction? It cannot come back.',
    'actions.saved' => 'Saved',
    'actions.enable' => 'Enable',
    'actions.disable' => 'Disable',
    'actions.delete_question' => 'Delete these instructions? Agents stop reading them.',
    'actions.deleted' => 'Instructions deleted',
    'actions.download' => 'Download',
    'actions.upload' => 'Upload',

    // ----------[ State ]----------

    'state.enabled' => 'Enabled',
    'state.disabled' => 'Disabled',

    // ----------[ Upload ]----------

    'upload.title' => 'Upload instructions',
    'upload.label' => 'Markdown files',
    'upload.hint' => 'Each file becomes one instruction named after the file. Up to 100 KB per file.',
    'upload.submit' => 'Upload',
    'upload.done' => 'Files uploaded',
    'upload.not_markdown' => ':file is not a Markdown file. Choose a file that ends in .md.',
    'upload.refused' => ':file was not uploaded: :reason',

    // ----------[ Shipped ]----------

    'shipped.title' => 'Built-in instructions',
    'shipped.about' => 'Agents read this before your own instructions. It cannot be changed, but a profile can leave it out.',
    'shipped.subtitle' => 'Read before yours',

    // ----------[ Landing ]----------

    'landing.way_line' => 'Write instructions for agents',

    // ----------[ Settings ]----------

    'settings.publish_automatically.description' => 'New instructions and skills go to every agent at once. When off, they wait until you press Publish.',
    'settings.publish_automatically.label' => 'Publish automatically',

    // ----------[ Editor ]----------

    'editor.enabled' => 'Enabled',
    'editor.audience' => 'Applies to',
    'editor.built_in' => 'Built-in instructions',
    'editor.previous' => 'After',
    'editor.status' => 'Status',
    'editor.change' => 'Change of',

    // ----------[ Overview ]----------

    'overview.heading' => 'Instructions that hold',

    // ----------[ Refused ]----------

    'refused.decided' => 'Instruction :number is no open proposal, so there is nothing to approve or refuse.',
    'refused.only_users_approve' => 'Only a user approves instruction :number. No agent follows it until they do.',
    'refused.only_users_change' => 'Agents follow instruction :number, so only a user deletes it. Ask your user.',

    // ----------[ Filters ]----------

    'filters.list.active' => 'Active',
    'filters.list.all' => 'All',
    'filters.list.proposed' => 'Needs you',

    // ----------[ List Item ]----------

    'list_item.change' => 'Change of :number',
    'list_item.number' => 'Instruction :number',

    // ----------[ Status ]----------

    'status.active' => 'Active',
    'status.proposed' => 'Needs you',
    'status.refused' => 'Refused',
];
