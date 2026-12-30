<?php

declare(strict_types=1);

return [
    // ----------[ Actions ]----------

    'actions.bring_back' => 'Restore this version',
    'actions.delete' => 'Delete',
    'actions.delete_question' => 'Delete this artifact?',
    'actions.deleted' => 'Artifact deleted',
    'actions.download' => 'Download source',
    'actions.open' => 'Open artifact',
    'actions.rename' => 'Rename',
    'actions.restore' => 'Restore',
    'actions.restore_line' => 'It becomes the newest version. All other versions stay in the history.',
    'actions.restore_question' => 'Restore version :version?',
    'actions.try_again' => 'Try again',

    // ----------[ Card ]----------

    'card.label' => 'Artifact',
    'card.version' => 'Version :version',

    // ----------[ Choice ]----------

    'choice.as_journal' => 'As the journal',
    'choice.label' => 'Design system',
    'choice.none' => 'None',

    // ----------[ Frontend ]----------

    'frontend.choice.label' => 'Design system',
    'frontend.choice.of_journal' => 'Default of the journal',
    'frontend.choice.readable' => 'Every agent in this journal can read it',
    'frontend.choice.new' => 'New design system',
    'frontend.column.artifact' => 'Artifact',
    'frontend.column.maker' => 'Made by',
    'frontend.column.project' => 'Project',
    'frontend.column.type' => 'Type',
    'frontend.column.updated' => 'Updated',
    'frontend.comments' => 'Comments',
    'frontend.earlier' => 'Older version',
    'frontend.exit_full_screen' => 'Exit full screen',
    'frontend.full_screen' => 'Full screen',
    'frontend.history' => 'History',
    'frontend.left_out' => 'Removed from the screens',
    'frontend.newer' => 'Go to newest version',
    'frontend.next' => 'Next screen',
    'frontend.none' => 'Nothing published yet',
    'frontend.of' => ':position of :total',
    'frontend.previews.next' => 'Next screens',
    'frontend.previews.previous' => 'Previous screens',
    'frontend.previews.range' => ':from–:to of :total',
    'frontend.previous' => 'Previous screen',
    'frontend.screens' => 'Screens',
    'frontend.review.link_ends' => 'Link ends :date',
    'frontend.review.limit' => 'Limit reached · Resets :date',
    'frontend.review.all_opened' => 'All opened',
    'frontend.review.busy' => 'A review is already open',
    'frontend.review.discard' => 'Discard and review',
    'frontend.review.ended_by_update' => 'Ended by an update · Review again',
    'frontend.review.file' => 'Open file',
    'frontend.review.getting_ready' => 'Getting ready',
    'frontend.review.hidden' => 'Hidden text, embedded fonts and files from chats go out too',
    'frontend.review.no_link' => 'No link',
    'frontend.review.opened' => 'Opened :opened of :total',
    'frontend.review.save' => 'Save',
    'frontend.review.saved_copies' => 'Anyone you send the link to can save it and pass it on',
    'frontend.review.start' => 'Review version :version',
    'frontend.review.system' => 'Its design system’s styles and fonts go with it',
    'frontend.review.title' => 'Title',
    'frontend.review.caption' => 'Caption',
    'frontend.review.again' => 'Review again',
    'frontend.review.words' => 'What goes out',
    'frontend.review.where_text' => 'Text',
    'frontend.review.where_style' => 'Style',
    'frontend.share.no_address' => 'No public address',
    'frontend.share.set_up' => 'Set up a tunnel',
    'frontend.share.title' => 'Anyone with the link',
    'frontend.share.warning' => 'If this address gets too busy or is blocked, shared chats and connected machines that use it can stop working too.',
    'frontend.source' => 'Source',
    'frontend.views' => 'View',
    'frontend.system.choose' => 'Choose a zip',
    'frontend.system.choose_another' => 'Choose another',
    'frontend.system.create' => 'Create',
    'frontend.system.file' => 'Zip file',
    'frontend.system.files' => ':count files · :size',
    'frontend.system.good' => 'Good',
    'frontend.system.left_out' => 'Left out',
    'frontend.system.new' => 'New design system',
    'frontend.system.reading' => 'Reading',
    'frontend.system.title' => 'Title',
    'frontend.system.what' => 'What is in it',
    'frontend.system.wrong' => 'Wrong',
    'frontend.page' => 'Page',
    'frontend.system.agents_get' => 'Agents get',
    'frontend.system.colours' => 'Colours',
    'frontend.system.components' => 'Components',
    'frontend.system.read_all' => 'Read all',
    'frontend.system.read_less' => 'Read less',
    'frontend.system.rules' => 'Rules',
    'frontend.system.type' => 'Type',

    // ----------[ Domain ]----------

    'domain.description' => 'Designs and reports your agents make, to look at in your journal.',
    'domain.title' => 'Artifacts',

    // ----------[ Empty Notice ]----------

    'empty_notice.text' => 'Ask an agent for a design or a report.',
    'empty_notice.title' => 'No artifacts yet',

    // ----------[ Fields ]----------

    'fields.summary' => 'Summary',
    'fields.title' => 'Title',

    // ----------[ Landing ]----------

    'landing.count' => ':count artifact|:count artifacts',

    // ----------[ Left Out ]----------

    'left_out.address' => ':name wasn’t loaded. An artifact can’t load anything from the internet.',
    'left_out.attribute' => 'The attribute :name isn’t allowed, so it was removed.',
    'left_out.field_type' => 'The field type :name isn’t allowed, so it was removed.',
    'left_out.from_outside' => ':name wasn’t loaded. An artifact can’t load anything from the internet.',
    'left_out.part_content' => 'The content inside the part :name is ignored.',
    'left_out.part_depth' => 'The part :name is nested too deep.',
    'left_out.part_missing' => 'The part :name doesn’t exist.',
    'left_out.picture' => 'Images aren’t supported yet: :name.',
    'left_out.script' => 'Scripts don’t run.',
    'left_out.shape_function' => 'The shape function :name isn’t allowed, so it was removed.',
    'left_out.shape_in_sheet' => 'The shape :name in the style sheet isn’t allowed, so it was removed.',
    'left_out.style_address' => 'The style address :name isn’t allowed, so it was removed.',
    'left_out.style_function' => 'The style function :name isn’t allowed, so it was removed.',
    'left_out.style_property' => 'The style :name isn’t allowed, so it was removed.',
    'left_out.style_unreadable' => 'A style couldn’t be read: :name.',
    'left_out.unlisted' => ':name isn’t allowed, so it was removed.',
    'left_out.use_address' => ':name in a use element isn’t allowed, so it was removed.',
    'left_out.use_href' => ':name in a use element isn’t allowed, so it was removed.',
    'left_out.use_symbol' => ':name in a use element isn’t allowed, so it was removed.',

    // ----------[ Navigation ]----------

    'navigation.label' => 'Artifacts',

    // ----------[ Not Shown ]----------

    'not_shown.control_character' => 'It contains unsupported characters',
    'not_shown.draws_itself' => 'It includes itself',
    'not_shown.file_too_large' => 'A file is too large',
    'not_shown.not_utf8' => 'It isn’t UTF-8 text',
    'not_shown.other' => 'Something went wrong',
    'not_shown.page_too_large' => 'The screen is too large',
    'not_shown.reads_differently' => 'It couldn’t be read reliably',
    'not_shown.too_deep' => 'It is nested too deep',
    'not_shown.too_many_pieces' => 'It’s too complex',
    'not_shown.too_much_drawn' => 'It’s too complex',

    // ----------[ Filters ]----------

    'filters.list.label.all' => 'All',
    'filters.list.label.designs' => 'Designs',
    'filters.list.label.reports' => 'Reports',
    'filters.list.label.systems' => 'Design systems',

    // ----------[ System ]----------

    'system.changed' => ':count line changed|:count lines changed',
    'system.gets_rules' => 'Rules',
    'system.gets_rules_detail' => 'What it says to do',
    'system.gets_values' => 'Values',
    'system.gets_values_detail' => 'Colours, sizes, components',
    'system.lines' => ':count line|:count lines',
    'system.new' => 'New design system',
    'system.newer' => 'Version :version is there · You use :used',
    'system.not_chosen' => 'Not chosen',
    'system.not_yet' => 'Not yet',
    'system.of_journal' => 'Default of the journal',
    'system.use_rules' => 'Use these rules',
    'system.use_version' => 'Use version :version',
    'system.used_by' => 'Used by :count project|Used by :count projects',
    'system.version_line' => 'Version :version · :when',
    'system.way' => 'From a zip with its rules, colours and components',

    // ----------[ Mcp ]----------

    'mcp.tools.create.description' => 'Makes a design or a report with the next artifact number, and answers with the guide of its type.',
    'mcp.tools.create.project.description' => 'The id of the project it is for; the one you work in when left out.',
    'mcp.tools.create.system.description' => 'The id of a design system a person chose, when your user names one; else the chosen one counts.',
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

    'page.made_by' => 'Made by :name · Version :version',
    'page.version' => 'Version :version',
    'page.wide' => ':width wide',

    // ----------[ Screen ]----------

    'screen.gave_up' => 'Couldn’t show this screen · Gave up after :count tries',
    'screen.getting_ready' => 'Preparing…',
    'screen.not_shown' => 'Couldn’t show this screen',
    'screen.not_shown_because' => 'Couldn’t show this screen · :reason',
    'screen.refused' => 'Not available',
    'screen.reload' => 'Reload the page to see this screen',

    // ----------[ Share ]----------

    'share.holds_chat_file' => 'Contains a file from a chat',

    // ----------[ Link ]----------

    'link.refused.changed' => 'Sharing changed · Check again',
    'link.refused.label' => 'Up to 80 plain characters',
    'link.refused.no_room' => 'No room for another copy',
    'link.refused.no_address' => 'No public address',
    'link.refused.person_only' => 'Only a signed-in person shares by link',
    'link.refused.review_again' => 'Review again',
    'link.refused.review_open' => 'A review is already open',
    'link.refused.too_many' => '100 links is the most',

    // ----------[ Release ]----------

    'release.fault.no_room' => 'No room on the disk',
    'release.fault.not_certain' => 'A screen holds something that can’t be shared safely',
    'release.fault.not_made' => 'Couldn’t make the copy',
    'release.fault.screen_not_shown' => 'A screen can’t be shown',
    'release.fault.too_large' => 'Too large to share',
    'release.screen' => 'Screen :number',
    'release.title' => 'Shared design',

    // ----------[ Refused ]----------

    'refused.archive' => ':path is an archive, which a design system does not take.',
    'refused.only_version' => 'You may read version :version of this design system, the one in use.',
    'refused.system_not_chosen' => 'No person chose that design system anywhere. Ask your user to choose it under Settings or on the project.',
    'refused.no_system' => 'That is no design system you can choose.',
    'refused.may_not_choose' => 'You may not choose a design system here.',
    'refused.newer_version' => 'Version :version came in between. Look at it first.',
    'refused.not_your_system' => 'This version is not chosen where you can change it.',
    'refused.system_by_person_only' => 'Only a person brings in a design system, as a zip under Artifacts.',
    'refused.bundle_too_complex' => ':path has too many parts to be read. Make it simpler.',
    'refused.rules_hidden' => 'README.md holds characters nobody can see or that turn the direction of the words. Take them out.',
    'refused.rules_not_utf8' => 'README.md is not UTF-8 text.',
    'refused.rules_too_large' => 'README.md holds :size at most.',
    'refused.rules_too_many_lines' => 'README.md holds :lines lines at most, empty ones not counted.',
    'refused.tokens_too_large' => 'tokens.json holds :size at most.',
    'refused.tokens_too_many_groups' => 'tokens.json holds :groups groups at most.',
    'refused.tokens_too_many_themes' => 'tokens.json holds :themes themes at most.',
    'refused.system_file_missing' => 'A design system keeps :path.',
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

    'source.cut' => 'This is only the beginning. Download the source to see all of it.',
    'source.font' => 'Font file',
    'source.left_out' => '==== :path (:size, not in this file) ====',
    'source.no_text' => 'This file can’t be shown as text',

    // ----------[ Type ]----------

    'type.design' => 'Design',
    'type.report' => 'Report',
    'type.system' => 'Design system',

    // ----------[ Zip ]----------

    'zip.at_most' => ':count, :limit at most',
    'zip.at_the_top' => 'Belongs at the top',
    'zip.bad_tokens' => 'tokens.json cannot be read',
    'zip.both_bundles' => 'bundle.css · components/bundle.css',
    'zip.bundle_detail' => 'bundle.css, :size',
    'zip.beside_rules' => 'Belongs beside README.md',
    'zip.bundle' => 'Stylesheet',
    'zip.colours' => 'Colours',
    'zip.components' => 'Components',
    'zip.file_too_large' => 'A file is too large',
    'zip.fonts' => ':count font|:count fonts',
    'zip.leads_outside' => 'A name leads outside',
    'zip.link' => 'A link',
    'zip.locked' => 'A locked file',
    'zip.nested_archive' => 'An archive inside',
    'zip.no_bundle' => 'No bundle.css',
    'zip.no_rules' => 'No README.md',
    'zip.no_tokens' => 'No tokens.json',
    'zip.not_a_zip' => 'Not a zip file',
    'zip.not_loaded' => 'Not loaded',
    'zip.not_plain' => 'Not a plain file',
    'zip.not_run' => 'Not run',
    'zip.not_taken' => 'Not part of a design system',
    'zip.outside_font' => 'A font from outside',
    'zip.picture' => 'Pictures are not taken yet',
    'zip.refused' => 'Not taken',
    'zip.rules' => 'Rules',
    'zip.rules_detail' => 'README.md, :count rule|README.md, :count rules',
    'zip.rules_hidden' => 'Hidden characters',
    'zip.rules_hidden_detail' => 'README.md holds characters nobody can see or that turn the direction of the words',
    'zip.rules_not_utf8' => 'Rules are not UTF-8',
    'zip.rules_not_utf8_detail' => 'README.md',
    'zip.rules_too_large' => 'The rules are too large',
    'zip.rules_too_large_detail' => 'README.md, :size at most',
    'zip.rules_too_many_lines' => 'Too many rules',
    'zip.rules_too_many_lines_detail' => 'README.md, :lines lines at most',
    'zip.same_name' => 'Two files with one name',
    'zip.script' => 'A script',
    'zip.size_of' => ':name :size, :limit at most',
    'zip.sizes' => ':count size|:count sizes',
    'zip.tokens_too_large' => 'The values are too large',
    'zip.tokens_too_large_detail' => 'tokens.json, :size at most',
    'zip.tokens_too_many_groups' => 'Too many groups',
    'zip.tokens_too_many_groups_detail' => 'tokens.json, :groups groups at most',
    'zip.bundle_too_complex' => 'The stylesheet has too many parts',
    'zip.bundle_too_large' => 'The stylesheet is too large',
    'zip.bundle_too_large_detail' => ':name, :size at most',
    'zip.no_room' => 'No room for artifacts',
    'zip.no_room_detail' => 'Delete artifacts or give them more room in Settings',
    'zip.tokens_too_many_themes' => 'Too many themes',
    'zip.tokens_too_many_themes_detail' => 'tokens.json, :themes themes at most',
    'zip.too_large_unpacked' => 'Unpacks to too much',
    'zip.too_large_zip' => 'The zip is too large',
    'zip.too_many_entries' => 'Too many files',
    'zip.too_many_files' => 'Too many files',
    'zip.two_bundles' => 'Two stylesheets',
    'zip.type' => 'Type',
    'zip.unreadable' => 'A file cannot be read',
    'zip.wrong_size' => 'A file is not the size the zip says',

    // ----------[ Settings ]----------

    'settings.description.room' => 'How much disk space all artifacts together may use.',
    'settings.description.versions_each' => 'Above this number, the oldest versions of an artifact are deleted.',
    'settings.description.versions' => 'Above this number, the oldest versions are deleted. The newest version of each artifact always stays.',
    'settings.label.room' => 'Storage for artifacts',
    'settings.label.versions_each' => 'Versions per artifact',
    'settings.label.versions' => 'Versions in total',
    'settings.unit.megabytes' => 'MB',
    'settings.unit.versions' => 'versions',

    // ----------[ Version ]----------

    'version.brought_back' => 'Restored version :version',
    'version.brought_in' => 'Brought in from a zip',
];
