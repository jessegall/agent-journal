<?php

declare(strict_types=1);

return [
    // ----------[ Domain ]----------

    'domain.description' => 'Keep designs, notes and hand-ins that you and your agents write and come back to.',
    'domain.title' => 'Documents',

    // ----------[ Action ]----------

    'action.label.reopen' => 'Reopen',
    'action.label.settle' => 'Mark final',

    // ----------[ Actions ]----------

    'actions.delete_question' => 'Delete this document?',
    'actions.deleted' => 'Document deleted',
    'actions.label' => 'New document',
    'actions.download' => 'Download',

    // ----------[ Editor ]----------

    'editor.status' => 'Status',
    'editor.summary' => 'Summary',
    'editor.summary_placeholder' => 'Summary',

    // ----------[ List Item ]----------

    'list_item.from_document.line' => 'Document :number · :abstract',
    'list_item.from_document.line_without_abstract' => 'Document :number',

    // ----------[ Card ]----------

    'card.from_document.label' => 'Document :number',
    'card.from_document.revision' => 'Version :number',

    // ----------[ Empty Notice ]----------

    'empty_notice.text' => 'Designs, specs and notes',
    'empty_notice.title' => 'No documents yet',

    // ----------[ From Document ]----------

    'from_document.with_meta' => 'Document :number',

    // ----------[ Mark ]----------

    'mark.created' => 'Document created',
    'mark.created_group' => ':count documents created',

    // ----------[ Mcp ]----------

    'mcp.tools.create.abstract.description' => 'What it says, in one line.',
    'mcp.tools.create.body.description' => 'The whole text, in Markdown.',
    'mcp.tools.create.description' => 'Creates a document with the next document number.',
    'mcp.tools.create.title.description' => 'The title, in one line.',
    'mcp.tools.delete.description' => 'Deletes a document.',
    'mcp.tools.delete.document.description' => 'The id of the document.',
    'mcp.tools.hand_in_report.abstract.description' => 'What came out of the work, in one sentence. The agent that gave you the work reads this first.',
    'mcp.tools.hand_in_report.body.description' => 'The whole hand-in, in Markdown.',
    'mcp.tools.hand_in_report.description' => 'Hands in your work as a hand-in, which the user sees under Hand-ins. The agent that gave it gets one line with the title and the summary, and reads the rest when it needs it.',
    'mcp.tools.hand_in_report.done' => 'Handed in its work',
    'mcp.tools.hand_in_report.title.description' => 'The title, in one line.',
    'mcp.tools.hand_in_report.type.description' => 'document for what the user comes back to, such as a design, a guide or a decision: it gets its card in the chat. report for what you found or did.',
    'mcp.tools.update.abstract.description' => 'What it says, in one line.',
    'mcp.tools.update.body.description' => 'The whole text, in Markdown.',
    'mcp.tools.update.description' => 'Changes a document; what is left out stays.',
    'mcp.tools.update.document.description' => 'The id of the document.',
    'mcp.tools.update.status.description' => 'The new status.',
    'mcp.tools.update.title.description' => 'The title, in one line.',
    'mcp.tools.index.description' => 'Lists documents a page at a time, newest first, with their id, number, title, summary and status: yours, those of your subagents and of the agents above you, and what a user wrote, unless owner says otherwise.',
    'mcp.tools.read.chapter.description' => 'With the scope chapter: its number or its heading, as the scope chapters gives them.',
    'mcp.tools.read.description' => 'Reads a document, whoever wrote it: its summary, its chapters, one chapter, some lines or the whole text, of the newest or an earlier revision.',
    'mcp.tools.read.document.description' => 'The id of the document.',
    'mcp.tools.read.from_line.description' => 'With the scope lines: the first line to read.',
    'mcp.tools.read.revision.description' => 'The number of an earlier revision to read; the newest when left out. The scope revisions gives the numbers.',
    'mcp.tools.read.scope.description' => 'What to read: abstract for the summary, chapters for the list of chapters with their lines, chapter, lines, whole for all of it, or revisions for the list of its revisions.',
    'mcp.tools.read.to_line.description' => 'With the scope lines: the last line to read. Left out, it reads to the end.',

    // ----------[ Navigation ]----------

    'navigation.label' => 'Documents',
    'navigation.words' => 'reports, texts, designs',

    // ----------[ Reader History ]----------

    'reader_history' => 'History',

    // ----------[ Reader Outline ]----------

    'reader_outline' => 'Outline',

    // ----------[ Refused ]----------

    'refused.chapter_missing' => 'Document :number has no chapter ":chapter". Read its chapter list first.',
    'refused.revision_missing' => 'Document :number has no version :revision. Read its versions first.',
    'refused.lines_missing' => 'Document :number has only :count lines.',

    // ----------[ Resource ]----------

    'resource.action_notice' => 'Document :number saved',
    'resource.created_notice' => 'Document created',

    // ----------[ Revision ]----------

    'revision.to_reader_line.text' => 'Version :number',

    // ----------[ Status ]----------

    'status.label.open' => 'Open',
    'status.label.settled' => 'Final',

    // ----------[ Title ]----------

    'title' => 'Documents',

    // ----------[ Landing ]----------

    'landing.count' => '{1} :count document|[2,*] :count documents',
    'landing.way_line' => 'Write a document',

    // ----------[ Addressed Record ]----------

    'addressed_record.open_label' => 'Open document',

    // ----------[ Filters ]----------

    'filters.list.label.all' => 'All',
    'filters.list.label.open' => 'Open',
    'filters.list.label.reports' => 'Hand-ins',
    'filters.list.label.settled' => 'Final',

    // ----------[ Chat Panel ]----------

    'chat_panel.label' => 'Documents',
    'chat_panel.empty_notice.title' => 'No documents here',
    'chat_panel.empty_notice.text' => 'Documents in this chat',

    // ----------[ Report Line ]----------

    'report_line' => "Hand-in: :title. :summary\n\ndocument::report",

    // ----------[ Reports Panel ]----------

    'reports_panel.empty_notice.text' => 'Hand-ins of the agents in this chat',
    'reports_panel.empty_notice.title' => 'No hand-ins here',
    'reports_panel.label' => 'Hand-ins',

    // ----------[ Search ]----------

    'search.document' => 'Document',
];
