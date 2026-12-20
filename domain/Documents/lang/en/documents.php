<?php

declare(strict_types=1);

return [
    // ----------[ Domain ]----------

    'domain.description' => 'Keep designs, notes and reports that you and your agents write and come back to.',
    'domain.title' => 'Documents',

    // ----------[ Action ]----------

    'action.label.reopen' => 'Reopen',
    'action.label.settle' => 'Mark final',

    // ----------[ Actions ]----------

    'actions.edit' => 'Edit',
    'actions.delete_question' => 'Delete this document?',
    'actions.deleted' => 'Document deleted.',
    'actions.label' => 'New document',
    'actions.download' => 'Download',

    // ----------[ Card ]----------

    'card.from_document.label' => 'Document :number',
    'card.from_document.revision' => 'Revision :number',

    // ----------[ Creation Forms ]----------

    'creation_forms.label.abstract' => 'Summary',
    'creation_forms.label.document' => 'Text',
    'creation_forms.label.title' => 'Title',
    'creation_forms.placeholder.one_line_on' => 'Short summary',
    'creation_forms.placeholder.the_document_itself' => 'Write the document',
    'creation_forms.placeholder.what_the_document' => 'Title',
    'creation_forms.submit' => 'Create document',
    'creation_forms.title' => 'New document',

    // ----------[ Empty Notice ]----------

    'empty_notice.text' => 'A document holds a design, a spec or any knowledge worth keeping.',
    'empty_notice.title' => 'No documents yet',

    // ----------[ Form ]----------

    'form.edit.submit' => 'Save',
    'form.edit.title' => 'Edit document :number',
    'form.fields_of.label.abstract' => 'Summary',
    'form.fields_of.label.text' => 'Text',
    'form.fields_of.label.title' => 'Title',
    'form.fields_of.placeholder.markdown' => 'Markdown',
    'form.fields_of.placeholder.one_line' => 'One line',
    'form.fields_of.placeholder.what_it_is' => 'What it is about',

    // ----------[ From Document ]----------

    'from_document.with_meta' => 'Document :number',

    // ----------[ List Item ]----------

    'list_item.from_document.line' => 'Document :number · :abstract',
    'list_item.from_document.line_without_abstract' => 'Document :number',

    // ----------[ Mcp ]----------

    'mcp.tools.create.abstract.description' => 'What it says, in one line.',
    'mcp.tools.create.body.description' => 'The whole text, in Markdown.',
    'mcp.tools.create.description' => 'Creates a document with the next document number.',
    'mcp.tools.create.title.description' => 'The title, in one line.',
    'mcp.tools.delete.description' => 'Deletes a document.',
    'mcp.tools.delete.document.description' => 'The number of the document.',
    'mcp.tools.update.abstract.description' => 'What it says, in one line.',
    'mcp.tools.update.body.description' => 'The whole text, in Markdown.',
    'mcp.tools.update.description' => 'Changes a document; what is left out stays.',
    'mcp.tools.update.document.description' => 'The number of the document.',
    'mcp.tools.update.status.description' => 'The new status.',
    'mcp.tools.update.title.description' => 'The title, in one line.',
    'mcp.tools.index.description' => 'Lists every document, whoever wrote it, a page at a time, newest first, with its number, title, summary and status.',
    'mcp.tools.read.chapter.description' => 'For the part chapter: its number or its heading, as the part chapters gives them.',
    'mcp.tools.read.description' => 'Reads a document, whoever wrote it: its summary, its chapters, one chapter, some lines or the whole text.',
    'mcp.tools.read.document.description' => 'The number of the document.',
    'mcp.tools.read.from_line.description' => 'For the part lines: the first line to read.',
    'mcp.tools.read.part.description' => 'What to read: abstract for the summary, chapters for the list of chapters with their lines, chapter, lines, or whole for all of it.',
    'mcp.tools.read.to_line.description' => 'For the part lines: the last line to read. Left out, it reads to the end.',

    // ----------[ Navigation ]----------

    'navigation.label' => 'Documents',

    // ----------[ Reader History ]----------

    'reader_history' => 'History',

    // ----------[ Reader Outline ]----------

    'reader_outline' => 'Outline',

    // ----------[ Refused ]----------

    'refused.chapter_missing' => 'Document :number has no chapter ":chapter". Read its chapters first.',
    'refused.lines_missing' => 'Document :number has only :count lines.',
    'refused.ended' => 'Document :number is final and cannot be changed to :status.',

    // ----------[ Resource ]----------

    'resource.action_notice' => 'Document :number saved.',
    'resource.created_notice' => 'Document created.',

    // ----------[ Revision ]----------

    'revision.to_reader_line.text' => 'Revision :number',
    'revision.to_reader_line.time_format' => 'D MMMM, HH:mm',
    'revision.reader.current' => 'Current text',
    'revision.reader.current_line' => 'Open the text as it is now',
    'revision.reader.meta' => 'Document :document · Revision :revision',
    'revision.reader.saved_at' => 'Saved',
    'revision.reader.saved_by' => 'Saved by',

    // ----------[ Status ]----------

    'status.label.open' => 'Open',
    'status.label.settled' => 'Final',

    // ----------[ Title ]----------

    'title' => 'Documents',

    // ----------[ Landing ]----------

    'landing.way_line' => 'Write a document for you and your agents to read.',

    // ----------[ Addressed Record ]----------

    'addressed_record.open_label' => 'Open document',

    // ----------[ Filters ]----------

    'filters.list.label.all' => 'All',
    'filters.list.label.open' => 'Open',
    'filters.list.label.settled' => 'Settled',

    // ----------[ Chat Panel ]----------

    'chat_panel.label' => 'Documents',
    'chat_panel.empty_notice.title' => 'No documents here',
    'chat_panel.empty_notice.text' => 'Documents used in this chat show here.',
];
