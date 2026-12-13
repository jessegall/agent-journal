<?php

declare(strict_types=1);

return [
    // ----------[ Mcp ]----------

    'mcp.tools.create.description' => 'Creates a piece of instructions every agent reads.',
    'mcp.tools.create.name' => 'The short name of the piece.',
    'mcp.tools.create.body' => 'The instructions, in Markdown.',
    'mcp.tools.create.enabled' => 'Whether agents read it; on when left out.',
    'mcp.tools.update.description' => 'Changes a piece of instructions.',
    'mcp.tools.update.instruction' => 'The id of the piece.',
    'mcp.tools.update.name' => 'The short name of the piece.',
    'mcp.tools.update.body' => 'The instructions, in Markdown.',
    'mcp.tools.update.enabled' => 'Whether agents read it.',
    'mcp.tools.delete.description' => 'Deletes a piece of instructions.',
    'mcp.tools.delete.instruction' => 'The id of the piece.',

    // ----------[ Title ]----------

    'title' => 'Instructions',

    // ----------[ Navigation ]----------

    'navigation.label' => 'Instructions',

    // ----------[ Empty Notice ]----------

    'empty_notice.title' => 'No instructions of yours yet',
    'empty_notice.text' => 'Write what every agent should read, beside the journal\'s own instructions.',

    // ----------[ Actions ]----------

    'actions.label' => 'New instructions',
    'actions.edit' => 'Edit',
    'actions.saved' => 'Saved.',
    'actions.enable' => 'Switch on',
    'actions.disable' => 'Switch off',
    'actions.delete_question' => 'Delete these instructions? Agents stop reading them.',
    'actions.deleted' => 'Instructions deleted.',
    'actions.download' => 'Download',

    // ----------[ State ]----------

    'state.enabled' => 'Agents read it',
    'state.disabled' => 'Switched off',

    // ----------[ Form ]----------

    'form.create_title' => 'New instructions',
    'form.create_submit' => 'Create',
    'form.edit_title' => 'Edit instructions',
    'form.edit_submit' => 'Save',
    'form.name_label' => 'Name',
    'form.name_placeholder' => 'Tone',
    'form.body_label' => 'Instructions',
    'form.body_placeholder' => 'What every agent should read, in Markdown',
];
