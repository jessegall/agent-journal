<?php

declare(strict_types=1);

return [
    // ----------[ Actions ]----------

    'actions.bring_back' => 'Bring back',
    'actions.delete' => 'Delete',
    'actions.delete_question' => 'Delete this artifact?',
    'actions.deleted' => 'Artifact deleted',
    'actions.download' => 'Download source',
    'actions.open' => 'Open artifact',
    'actions.rename' => 'Rename',

    // ----------[ Card ]----------

    'card.label' => 'Artifact',
    'card.version' => 'Version :version',

    // ----------[ Domain ]----------

    'domain.description' => 'Designs and reports your agents make, to look at in your journal.',
    'domain.title' => 'Artifacts',

    // ----------[ Empty Notice ]----------

    'empty_notice.text' => 'Ask an agent for a design or a report.',
    'empty_notice.title' => 'No artifacts yet',

    // ----------[ Fields ]----------

    'fields.summary' => 'Summary',
    'fields.title' => 'Title',

    // ----------[ Frontend ]----------

    'frontend.column.artifact' => 'Artifact',
    'frontend.column.maker' => 'Made by',
    'frontend.column.project' => 'Project',
    'frontend.column.type' => 'Type',
    'frontend.column.updated' => 'Updated',
    'frontend.comments' => 'Comments',
    'frontend.earlier' => 'Earlier version',
    'frontend.history' => 'History',
    'frontend.left_out' => 'Left out',
    'frontend.newer' => 'Version :version is there',
    'frontend.next' => 'Next screen',
    'frontend.none' => 'Nothing published yet',
    'frontend.of' => ':position of :total',
    'frontend.previous' => 'Previous screen',
    'frontend.screens' => 'Screens',
    'frontend.source' => 'Source',
    'frontend.views' => 'View',

    // ----------[ Landing ]----------

    'landing.count' => ':count artifact|:count artifacts',

    // ----------[ Left Out ]----------

    'left_out.address' => ':name is not loaded. Nothing comes from outside.',
    'left_out.attribute' => 'The attribute :name is left out.',
    'left_out.field_type' => 'The field type :name is left out.',
    'left_out.from_outside' => ':name is not loaded. Nothing comes from outside.',
    'left_out.part_content' => 'The content of the part :name is left out.',
    'left_out.part_depth' => 'The part :name stands too deep.',
    'left_out.part_missing' => 'The part :name is not there.',
    'left_out.picture' => 'Pictures are not shown yet: :name.',
    'left_out.script' => 'Scripts do not run.',
    'left_out.shape_function' => 'The shape function :name is left out.',
    'left_out.shape_in_sheet' => 'The shape :name in the style sheet is left out.',
    'left_out.style_address' => 'The style address :name is left out.',
    'left_out.style_function' => 'The style function :name is left out.',
    'left_out.style_property' => 'The style :name is left out.',
    'left_out.style_unreadable' => 'A style could not be read: :name.',
    'left_out.unlisted' => ':name is left out.',
    'left_out.use_address' => ':name in a use element is left out.',
    'left_out.use_href' => ':name in a use element is left out.',
    'left_out.use_symbol' => ':name in a use element is left out.',

    // ----------[ Navigation ]----------

    'navigation.label' => 'Artifacts',

    // ----------[ Not Shown ]----------

    'not_shown.control_character' => 'It holds characters that cannot be shown',
    'not_shown.draws_itself' => 'It draws itself without end',
    'not_shown.file_too_large' => 'A file is too large',
    'not_shown.not_utf8' => 'It is not UTF-8 text',
    'not_shown.other' => 'It could not be made',
    'not_shown.page_too_large' => 'The screen is too large',
    'not_shown.reads_differently' => 'It does not read the same twice',
    'not_shown.too_deep' => 'It is nested too deep',
    'not_shown.too_much_drawn' => 'It draws too much',

    // ----------[ Filters ]----------

    'filters.list.label.all' => 'All',
    'filters.list.label.designs' => 'Designs',
    'filters.list.label.reports' => 'Reports',

    // ----------[ Mcp ]----------

    'mcp.tools.create.description' => 'Makes a design or a report with the next artifact number, and answers with the guide of its type.',
    'mcp.tools.create.project.description' => 'The id of the project it is for; the one you work in when left out.',
    'mcp.tools.create.summary.description' => 'What it shows, in one line.',
    'mcp.tools.create.title.description' => 'The title, in one line. For a report, what came out.',
    'mcp.tools.create.type.description' => 'design for screens, report for one page to read.',
    'mcp.tools.index.description' => 'Lists artifacts a page at a time, newest first: yours, those of your subagents and those shared with you.',
    'mcp.tools.publish.artifact.description' => 'The id of the artifact.',
    'mcp.tools.publish.based_on.description' => 'The version your changes are made on; 0 for the first.',
    'mcp.tools.publish.change.description' => 'What changed, in one line.',
    'mcp.tools.publish.description' => 'Gives an artifact a new version from whole files or the words that change. Files you leave out stay.',
    'mcp.tools.publish.edits.description' => 'Old words and new ones, instead of the whole file.',
    'mcp.tools.publish.files.description' => 'The files that change. Each takes exactly one of text, edits and upload.',
    'mcp.tools.publish.new.description' => 'The words that take their place.',
    'mcp.tools.publish.old.description' => 'Words that stand exactly once in the file.',
    'mcp.tools.publish.path.description' => 'artifact.json, style.css, screens/name.html, parts/name.html, data/name or fonts/name.woff2.',
    'mcp.tools.publish.removed.description' => 'The names of the files that go.',
    'mcp.tools.publish.text.description' => 'The whole file.',
    'mcp.tools.publish.upload.description' => 'The id of a file of a chat you can read.',
    'mcp.tools.read.artifact.description' => 'The id of the artifact.',
    'mcp.tools.read.description' => 'Reads an artifact: the list of its files, the text of those you name, or an earlier version.',
    'mcp.tools.read.files.description' => 'The names of the files whose text you want.',
    'mcp.tools.read.version.description' => 'The number of an earlier version; the newest when left out.',

    // ----------[ Page ]----------

    'page.gone' => 'No longer here',
    'page.made_by' => 'Made by :name · Version :version',
    'page.version' => 'Version :version',
    'page.wide' => ':width wide',

    // ----------[ Screen ]----------

    'screen.getting_ready' => 'Getting ready',
    'screen.not_shown' => 'Not shown',
    'screen.not_shown_because' => 'Not shown · :reason',
    'screen.refused' => 'Not available',
    'screen.reload' => 'Reload the page to see this screen',

    // ----------[ Share ]----------

    'share.holds_chat_file' => 'Holds a file of a chat',

    // ----------[ Refused ]----------

    'refused.call_too_large' => 'One call takes :limit bytes of text. Publish the files in more than one call.',
    'refused.changed_meanwhile' => ':name published version :version first and changed :files. Read it and publish on that version.',
    'refused.expired' => ':path waited too long to be published. Publish it again.',
    'refused.file_missing' => 'The version has no file :path.',
    'refused.file_too_large' => ':path is larger than the :limit bytes a file may hold. It was stopped after :written bytes.',
    'refused.font' => ':path is not a WOFF2 font. Fonts go in as WOFF2 only.',
    'refused.index' => 'artifact.json names no screen. Give it rows with screens, each with a name, a title and a size.',
    'refused.too_many_edits' => ':path takes :limit edits in one call. Send the whole file as text instead.',
    'refused.index_too_large' => 'artifact.json holds :limit bytes at most.',
    'refused.too_many_rows' => 'artifact.json holds :limit rows at most.',
    'refused.note_too_long' => 'The note of a row holds :limit characters at most.',
    'refused.read_too_large' => 'One read gives :limit bytes of text. Name fewer files.',
    'refused.report_screens' => 'A report has one screen.',
    'refused.shared_by_person_only' => 'A file of a chat is in this artifact, so only a person shares it. Ask :name to use Share… on its page.',
    'refused.shared_takes_no_chat_file' => ':path is a file of a chat, and this artifact is shared. Leave it out, or ask :name to stop sharing, then share it anew.',
    'refused.screen_missing' => 'artifact.json names the screen :screen, and screens/:screen.html is not there.',
    'refused.screen_size' => 'The size of :screen is not one. Take desktop, laptop, phone, report or two numbers.',
    'refused.screen_twice' => 'artifact.json names the screen :screen twice.',
    'refused.name' => ':path is no name of an artifact. Use artifact.json, style.css, screens/, parts/, data/ or fonts/.',
    'refused.old_words' => 'The old words stand :count times in :path, and must stand there exactly once.',
    'refused.one_content' => ':path takes exactly one of text, edits and upload.',
    'refused.picture' => ':path is a picture, which an artifact does not take yet. Draw it as SVG in the screen.',
    'refused.actor_room_full' => 'Your artifacts take a fifth of the :megabytes MB, the most for one agent. Ask your user to delete some or to give more room in Settings.',
    'refused.room_full' => 'The :megabytes MB for artifacts are full. Ask your user to delete artifacts or to give them more room in Settings.',
    'refused.too_many_files' => 'A version holds :limit files at most.',
    'refused.too_many_screens' => 'A version holds :limit screens at most.',
    'refused.twice' => ':path is named twice. Name each file once.',
    'refused.upload_missing' => 'The upload for :path is not there for you. Take one of a chat you can read.',
    'refused.version_missing' => 'The artifact has no version :version.',
    'refused.version_too_large' => 'A version holds :limit bytes at most.',

    // ----------[ Search ]----------

    'search.artifact' => 'Artifact',

    // ----------[ Source ]----------

    'source.cut' => 'Only the start is shown. Download the source for all of it.',
    'source.font' => 'A font',
    'source.left_out' => '==== :path (:size, not in this file) ====',
    'source.no_text' => 'This file is no text',

    // ----------[ Type ]----------

    'type.design' => 'Design',
    'type.report' => 'Report',

    // ----------[ Settings ]----------

    'settings.description.room' => 'How much disk the files of all artifacts may take.',
    'settings.description.versions_each' => 'Each artifact keeps its newest versions, up to this number.',
    'settings.description.versions' => 'Older versions beyond this number go. The newest of each artifact stays.',
    'settings.label.room' => 'Room for artifacts',
    'settings.label.versions_each' => 'Versions kept of each',
    'settings.label.versions' => 'Versions kept',
    'settings.unit.megabytes' => 'MB',
    'settings.unit.versions' => 'versions',

    // ----------[ Version ]----------

    'version.brought_back' => 'Brought back version :version',
];
