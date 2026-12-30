<?php

declare(strict_types=1);

return [
    // ----------[ Actions ]----------

    'actions.copy_text' => 'Copy text',
    'actions.delete' => 'Delete note',
    'actions.delete_question' => 'Delete this note?',
    'actions.deleted' => 'Note deleted',
    'actions.edit' => 'Edit note',
    'actions.label' => 'New note',

    // ----------[ Addressed Record ]----------

    'addressed_record.open_label' => 'Open note',

    // ----------[ Card ]----------

    'card.label' => 'Note :number',

    // ----------[ Chat Panel ]----------

    'chat_panel.empty_notice.text' => 'Notes in this chat',
    'chat_panel.empty_notice.title' => 'No notes here',
    'chat_panel.label' => 'Notes',

    // ----------[ Domain ]----------

    'domain.description' => 'Keep the facts of a project, such as the address of its server.',
    'domain.title' => 'Notes',

    // ----------[ Empty Notice ]----------

    'empty_notice.text' => 'Facts about a project, such as its server',
    'empty_notice.title' => 'No notes yet',

    // ----------[ Fields ]----------

    'fields.project' => 'Project',
    'fields.text' => 'Text',
    'fields.title' => 'Title',

    // ----------[ Filters ]----------

    'filters.list.label.all' => 'All',
    'filters.list.label.without_project' => 'No project',

    // ----------[ Mark ]----------

    'mark.read' => 'Read a note',
    'mark.read_group' => 'Read :count notes',

    // ----------[ Landing ]----------

    'landing.count' => '{1} :count note|[2,*] :count notes',

    // ----------[ Mcp ]----------

    'mcp.tools.create.description' => 'Keeps a fact with a project, such as the address of its server. The user finds it, and so do you; share it with records_share when others need it. Look with notes_index first: change the note that says it already. Never put a key or a password in it.',
    'mcp.tools.create.project.description' => 'The id of the project it is for, or none for a note outside every project. Leave it out for the project you work in.',
    'mcp.tools.create.text.description' => 'The fact in Markdown, the most important part on the first line, as lists show that line.',
    'mcp.tools.create.title.description' => 'What it is about, such as Test server.',
    'mcp.tools.delete.description' => 'Deletes a note.',
    'mcp.tools.delete.note.description' => 'The id of the note.',
    'mcp.tools.index.description' => 'Lists the notes of a project a page at a time, by title, with their id, number, title, project and first line. With a number it gives that one note, whatever its project, with its text.',
    'mcp.tools.index.project.description' => 'The id of the project. Leave it out for the project you work in.',
    'mcp.tools.read.description' => 'Gives a note with its whole text.',
    'mcp.tools.read.note.description' => 'The id of the note.',
    'mcp.tools.update.description' => 'Changes a note; what is left out stays.',
    'mcp.tools.update.note.description' => 'The id of the note.',
    'mcp.tools.update.project.description' => 'The id of the project it goes to.',
    'mcp.tools.update.text.description' => 'The whole new text, in Markdown.',
    'mcp.tools.update.title.description' => 'The new title.',

    // ----------[ Navigation ]----------

    'navigation.label' => 'Notes',
    'navigation.words' => 'facts',

    // ----------[ Overview ]----------

    'overview.heading' => 'Notes of this project',
    'overview.left_out' => '{1} - One more note: find it with notes_index.|[2,*] - :count more notes: find them with notes_index.',
    'overview.note' => '- Note :number (note::id) :title: :line',

    // ----------[ Project ]----------

    'project.none' => 'No project',

    // ----------[ Project Records ]----------

    'project_records.question' => '{1} Move its note to|[2,*] Move its :count notes to',

    // ----------[ Reader ]----------

    'reader.added' => 'Added',
    'reader.added_by' => 'Added by',
    'reader.changed' => 'Updated',
    'reader.changed_by' => 'Updated by',
    'reader.meta' => 'Note :number',
    'reader.project' => 'Project',

    // ----------[ Refused ]----------

    'refused.filter_against_project' => 'These notes belong to no project.',
    'refused.project_gone' => 'There is no such project.',
    'refused.project_in_use' => '{1} This project still has a note. Only a user can delete it, and chooses where the note goes.|[2,*] This project still has :count notes. Only a user can delete it, and chooses where they go.',
    'refused.without_project' => 'Choose a project for the note.',

    // ----------[ Resource ]----------

    'resource.action_notice' => 'Note saved',
    'resource.created_notice' => 'Note created',

    // ----------[ Title ]----------

    'title' => 'Notes',

    // ----------[ Search ]----------

    'search.note' => 'Note',
];
