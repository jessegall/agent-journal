<?php

declare(strict_types=1);

return [
    // ----------[ Domain ]----------

    'domain.description' => 'Write the standing instructions every agent reads when it starts working for you.',
    'domain.title' => 'Instructions',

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

    'empty_notice.title' => 'No instructions yet',
    'empty_notice.text' => 'Add instructions every agent reads, alongside the journal\'s own.',

    // ----------[ Actions ]----------

    'actions.label' => 'New instructions',
    'actions.edit' => 'Edit',
    'actions.saved' => 'Saved.',
    'actions.enable' => 'Enable',
    'actions.disable' => 'Disable',
    'actions.delete_question' => 'Delete these instructions? Agents stop reading them.',
    'actions.deleted' => 'Instructions deleted.',
    'actions.download' => 'Download',
    'actions.upload' => 'Upload',

    // ----------[ State ]----------

    'state.enabled' => 'Enabled',
    'state.disabled' => 'Disabled',

    // ----------[ Form ]----------

    'form.create_title' => 'New instructions',
    'form.create_submit' => 'Create',
    'form.edit_title' => 'Edit instructions',
    'form.edit_submit' => 'Save',
    'form.name_label' => 'Name',
    'form.name_placeholder' => 'Tone',
    'form.body_label' => 'Instructions',
    'form.body_placeholder' => 'What every agent should read, in Markdown',

    // ----------[ Upload ]----------

    'upload.title' => 'Upload instructions',
    'upload.label' => 'Markdown files',
    'upload.hint' => 'Each file becomes one instruction named after the file. Up to 100 KB per file.',
    'upload.submit' => 'Upload',
    'upload.done' => 'Files uploaded.',
    'upload.not_markdown' => ':file is not a Markdown file. Choose a file that ends in .md.',
    'upload.refused' => ':file was not uploaded: :reason',

    // ----------[ Shipped ]----------

    'shipped.title' => 'Built-in instructions',
    'shipped.subtitle' => 'Every agent reads these before yours. They cannot be changed.',
    'shipped.note' => '{0} :source · no agent reads it|{1} :source · read by 1 agent|[2,*] :source · read by :count agents',
    'shipped.source.journal' => 'Journal',
    'shipped.source.domain' => 'Journal feature',

    // ----------[ Landing ]----------

    'landing.way_line' => 'Write instructions that agents read at the start.',

    // ----------[ Settings ]----------

    'settings.publish_automatically.description' => 'New instructions and skills go to every agent at once. When off, they wait until you press Publish.',
    'settings.publish_automatically.label' => 'Publish automatically',

    // ----------[ Mark ]----------

    'mark.request' => 'Instruction request',
];
