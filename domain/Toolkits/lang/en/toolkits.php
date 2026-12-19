<?php

declare(strict_types=1);

return [
    // ----------[ Actions ]----------

    'actions.archive' => 'New tool from an archive',
    'actions.copy' => 'Copy',
    'actions.create' => 'New toolkit',
    'actions.edit' => 'Edit',
    'actions.new_tool' => 'New tool',

    // ----------[ And ]----------

    'and' => ' and ',

    // ----------[ Archive ]----------

    'archive.checked' => 'The SHA-256 matches, and :commands can be saved.',
    'archive.checking' => 'Downloading the archive and checking it',
    'archive.refused' => 'This archive cannot be used.',
    'archive.save' => 'Save',
    'archive.saved' => '{1} Saved as a tool. Put it in a toolkit to use it.|[2,*] Saved as :count tools. Put them in a toolkit to use them.',

    // ----------[ Archive Refused ]----------

    'archive_refused.architecture' => ':path is not a program for :platform. Choose the archive made for it.',
    'archive_refused.command' => 'A command has small letters, digits, dots and dashes, and no spaces.',
    'archive_refused.digest' => 'The file’s SHA-256 starts with :found, not :given. Check the link and the SHA-256 the release page gives.',
    'archive_refused.member' => 'Name the file in the archive.',
    'archive_refused.missing' => ':path is not in the archive. It holds: :members.',
    'archive_refused.not_checked' => 'Check the archive first, then save it.',
    'archive_refused.not_public' => 'Use an https:// link to a public site.',
    'archive_refused.outside' => 'The archive holds :path, which points outside its folder. Archives with such files are refused.',
    'archive_refused.sha256' => 'A SHA-256 is 64 letters and digits, from a to f and 0 to 9.',
    'archive_refused.too_large' => 'The archive is larger than a tool may be: 500 MB packed, 1 GB unpacked.',
    'archive_refused.unfinished' => 'The check stopped before it ended. Check the archive again.',
    'archive_refused.unreachable' => 'The link gives no file. Check it in a browser.',
    'archive_refused.unreadable' => 'This is no ZIP or tar.gz file, or it is damaged or locked with a password.',

    // ----------[ Blocks ]----------

    'blocks.clash' => ':command comes from :name too. Keep one of them.',
    'blocks.includes' => 'Includes :names.',
    'blocks.installed' => 'Installed',
    'blocks.installing' => 'Installing',
    'blocks.left_out' => ':commands left out',
    'blocks.newer' => 'Version :version updates what it installs.',
    'blocks.newer_adds' => 'Version :version adds :added.',
    'blocks.newer_changes' => 'Version :version adds :added and takes away :removed.',
    'blocks.newer_removes' => 'Version :version takes away :removed.',
    'blocks.not_installed' => 'Not installed',
    'blocks.shared' => '{1} :commands is in :name too, and installed once.|[2,*] :commands are in :name too, and installed once.',

    // ----------[ Chooser ]----------

    'chooser.title' => 'Toolkits',

    // ----------[ Domain ]----------

    'domain.description' => 'Choose the command-line programs agents start with.',
    'domain.title' => 'Toolkits',

    // ----------[ Editor ]----------

    'editor.copy_note' => 'The copy is yours to change. It is not updated with the journal.',
    'editor.copy_of' => 'Copy of :name',
    'editor.edit_note' => 'Images that have it keep the version they were saved with until you update them.',
    'editor.saved' => 'Saved.',

    // ----------[ Empty Notice ]----------

    'empty_notice.text' => 'Toolkits you make show in this list.',
    'empty_notice.title' => 'No toolkits here',

    // ----------[ Filters ]----------

    'filters.local' => 'Custom',
    'filters.toolkits' => 'Toolkits',
    'filters.tools' => 'Tools',

    // ----------[ Frontend ]----------

    'frontend.archive.add' => 'Add a program',
    'frontend.archive.arguments' => 'Check with',
    'frontend.archive.arguments_placeholder' => '--version',
    'frontend.archive.cancel' => 'Cancel',
    'frontend.archive.command' => 'Command',
    'frontend.archive.command_placeholder' => 'duckdb',
    'frontend.archive.line' => 'One download of ready-made programs. It is checked before anything is unpacked, and nothing in it is run.',
    'frontend.archive.member' => 'File in the archive',
    'frontend.archive.member_placeholder' => 'duckdb',
    'frontend.archive.name' => 'Name',
    'frontend.archive.name_placeholder' => 'DuckDB',
    'frontend.archive.platform' => 'Platform',
    'frontend.archive.programs' => 'Programs in the archive',
    'frontend.archive.save' => 'Save',
    'frontend.archive.sha256' => 'SHA-256',
    'frontend.archive.sha256_hint' => 'From the release page',
    'frontend.archive.title' => 'New tool from an archive',
    'frontend.archive.url' => 'Archive link',
    'frontend.archive.url_hint' => 'A .zip or .tar.gz file of at most 500 MB',
    'frontend.archive.verification' => 'Check archive',
    'frontend.editor.add_named' => 'Add :name',
    'frontend.editor.cancel' => 'Cancel',
    'frontend.editor.choose' => 'Choose what goes in it',
    'frontend.editor.copy_title' => 'Copy toolkit',
    'frontend.editor.create' => 'Create',
    'frontend.editor.create_title' => 'New toolkit',
    'frontend.editor.edit_title' => 'Edit toolkit',
    'frontend.editor.empty' => 'Add a tool below, or make a new one.',
    'frontend.editor.gives' => 'Gives :commands',
    'frontend.editor.held' => 'In this toolkit',
    'frontend.editor.name' => 'Name',
    'frontend.editor.new_mark' => 'New',
    'frontend.editor.new_tool' => 'New tool',
    'frontend.editor.no_tool' => 'No tool has “:words”',
    'frontend.editor.none' => 'Nothing has “:words”',
    'frontend.editor.none_to_add' => 'No toolkits to add',
    'frontend.editor.others' => 'Add a tool',
    'frontend.editor.save' => 'Save',
    'frontend.editor.search_tools' => 'Search tools',
    'frontend.editor.take_out' => 'Take out :name',
    'frontend.editor.waiting' => 'Reading the toolkits',
    'frontend.image.add' => 'Add',
    'frontend.image.add_named' => 'Add :name',
    'frontend.image.add_toolkit' => 'Add toolkit',
    'frontend.image.added' => 'Added',
    'frontend.image.all' => 'All',
    'frontend.image.down' => 'Move down',
    'frontend.image.drag_add' => '+ Add to the image',
    'frontend.image.drag_hint' => 'Drag to the image',
    'frontend.image.drag_out' => 'Take out',
    'frontend.image.drop_out' => 'Drop here to take it out',
    'frontend.image.grip' => 'Move :name with the arrow keys',
    'frontend.image.held' => 'On the image',
    'frontend.image.in_base' => 'In the base image',
    'frontend.image.leave_line' => 'An image has changes that are not saved. They are lost when you leave.',
    'frontend.image.leave_title' => 'Leave without saving?',
    'frontend.image.more' => 'More for :name',
    'frontend.image.not_added' => 'Not added',
    'frontend.image.open' => 'Open toolkit',
    'frontend.image.remove' => 'Remove',
    'frontend.image.renew' => 'Update',
    'frontend.image.search' => 'Search toolkits',
    'frontend.image.show' => 'Show',
    'frontend.image.take_out' => 'Take out :name',
    'frontend.image.up' => 'Move up',
    'frontend.image.waiting' => 'Reading the toolkits',
    'frontend.placement.add' => 'Add to image',
    'frontend.placement.add_to' => 'Add to :name',
    'frontend.placement.has' => 'Has it',
    'frontend.tool.add' => 'Add to toolkit',
    'frontend.tool.add_command' => 'Add command',
    'frontend.tool.back' => 'Back',
    'frontend.tool.back_label' => 'Back to the toolkit',
    'frontend.tool.cancel' => 'Cancel',
    'frontend.tool.choose_step' => 'Choose how it is installed.',
    'frontend.tool.command' => 'Command',
    'frontend.tool.command_needed' => 'Give it at least one command.',
    'frontend.tool.commands' => 'Commands',
    'frontend.tool.commands_hint' => 'What agents type, and the program of the step it runs.',
    'frontend.tool.create' => 'Create',
    'frontend.tool.fix' => 'Fix the marked fields.',
    'frontend.tool.for' => 'For :name',
    'frontend.tool.for_new' => 'For the new toolkit',
    'frontend.tool.gives' => 'Gives :commands',
    'frontend.tool.in_base' => ':name is in the base image already. Name the command differently.',
    'frontend.tool.name' => 'Name',
    'frontend.tool.name_needed' => 'Name the tool.',
    'frontend.tool.name_placeholder' => 'ffmpeg',
    'frontend.tool.name_taken' => 'A tool named :name exists. Choose another name.',
    'frontend.tool.probe' => 'Check',
    'frontend.tool.probe_hint' => 'Run once after the install, to prove each command works.',
    'frontend.tool.remove_command' => 'Take out :name',
    'frontend.tool.runs' => 'runs',
    'frontend.tool.step' => 'Installed by',
    'frontend.tool.step_hint' => 'The install step puts the programs on the image. Steps come with the journal or from an archive you imported.',
    'frontend.tool.step_placeholder' => 'Choose an install step',
    'frontend.tool.taken' => ':name comes from another tool. Name the command differently.',
    'frontend.tool.title' => 'New tool',
    'frontend.tool.twice' => ':name stands twice. Name the command differently.',
    'frontend.tool.waiting' => 'Reading the install steps',

    // ----------[ Image ]----------

    'image.building' => 'Building the image. New agents wait until it is done.',
    'image.clash' => '{1} :commands comes from two toolkits. Take one of them out.|[2,*] :commands come from two toolkits. Take one of them out.',
    'image.failed' => 'New agents can\'t start. The image couldn\'t be built.',
    'image.installing' => 'Installing :name. New agents wait until it is done.',
    'image.not_installed' => 'New agents can\'t start. :name couldn\'t be installed.',
    'image.retried' => 'Building again.',
    'image.retry' => 'Retry',

    // ----------[ Images ]----------

    'images.bare' => 'No toolkits',
    'images.not_installed' => ':name couldn\'t be installed',

    // ----------[ Landing ]----------

    'landing.tab_line' => 'A toolkit is a set of commands you can add to an image.',
    'landing.way_line' => 'Put tools together under one name.',

    // ----------[ List ]----------

    'list.base_line' => 'In the base image · :commands',
    'list.custom_line' => 'Custom · :commands',
    'list.custom_summary' => '{0} Custom|{1} Custom · 1 command|[2,*] Custom · :count commands',
    'list.summary' => '{0} No commands|{1} 1 command|[2,*] :count commands',
    'list.tool_line' => ':step · :commands',

    // ----------[ Mcp ]----------

    'mcp.tools.archive.description' => 'Takes a custom toolkit out of the list. It is refused while an image or another toolkit has it.',
    'mcp.tools.archive.toolkit' => 'The key of the toolkit.',
    'mcp.tools.archive.version' => 'The version you read it at.',
    'mcp.tools.copy.commands' => 'For a tool only: each of its commands with the new name the copy gives it.',
    'mcp.tools.copy.description' => 'Copies a toolkit, or a tool whose commands need other names. A copy is not updated with the journal.',
    'mcp.tools.copy.name' => 'The name of the copy.',
    'mcp.tools.copy.toolkit' => 'The key of the toolkit or tool to copy.',
    'mcp.tools.create.contents' => 'The tools and toolkits in it, each by its key from toolkits_index.',
    'mcp.tools.create.description' => 'Makes a toolkit of tools and other toolkits. It is on no image until you put it on one with toolkits_save.',
    'mcp.tools.create.name' => 'What a user calls it, such as Data work.',
    'mcp.tools.index.description' => 'Lists the toolkits, or the tools that can go in one, with the commands each gives and what is in it.',
    'mcp.tools.retry.build' => 'The id of the build, as the list of images gives it.',
    'mcp.tools.retry.description' => 'Builds an image again after its build failed or stopped.',
    'mcp.tools.retry.version' => 'The version of the build you saw; leave it out to retry the build as it is now.',
    'mcp.tools.update.contents' => 'Everything that is in it after the change, each by its key.',
    'mcp.tools.update.description' => 'Changes a custom toolkit, as its next version. Images that have it keep the version they were saved with.',
    'mcp.tools.update.name' => 'A new name. Leave it out to keep the name.',
    'mcp.tools.update.toolkit' => 'The key of the toolkit.',
    'mcp.tools.update.version' => 'The version you read it at.',

    // ----------[ Reader ]----------

    'reader.about_base' => 'Everything in it is in the base image already.',
    'reader.about_local' => 'Custom.',
    'reader.about_shipped' => 'Comes with the journal and is updated with it.',
    'reader.base' => 'the base image',
    'reader.check' => 'Check',
    'reader.details' => 'Details',
    'reader.downloads' => 'Downloads',
    'reader.folder' => 'Folder',
    'reader.gives' => 'Gives agents :commands.',
    'reader.images' => 'Images',
    'reader.images_base' => 'Every image has these commands already: they are in the base image.',
    'reader.images_none' => 'No image uses it yet.',
    'reader.in_kits' => 'Toolkits',
    'reader.includes' => 'Includes',
    'reader.installed_by' => 'Installed by',
    'reader.installs' => 'Installs',
    'reader.key' => 'Key',
    'reader.needs' => 'Needs',
    'reader.needs_nothing' => 'Nothing',
    'reader.platforms' => 'Platforms',
    'reader.step_tools' => 'Tools from this step',
    'reader.tools' => 'Tools',
    'reader.version' => 'version :number',
    'reader.versions' => 'Versions',

    // ----------[ Refused ]----------

    'refused.archived' => 'This entry is archived. Copy it to make a new one.',
    'refused.argument' => 'An argument of :pin is longer than 256 bytes or holds a control character.',
    'refused.build_failed' => 'The programs of :toolkits could not be installed. Build them again or turn off those toolkits.',
    'refused.build_pending' => 'The programs of this agent are being installed. The message is sent once they are ready.',
    'refused.build_ready' => 'This build passed every check. There is nothing to retry.',
    'refused.catalog_collision' => 'This release ships :key, which a local entry already uses. Copy that entry under another key and archive it.',
    'refused.catalog_damaged' => 'The catalogue this release ships is damaged at :key. Install the release again.',
    'refused.cycle' => ':path names itself again. Take the last link out.',
    'refused.definition_keys' => 'This definition holds keys its type does not have, or misses some.',
    'refused.exports' => 'Give every program of the tool a new name, and only those.',
    'refused.in_use' => '{1} :names still uses this entry. Remove it there first.|[2,*] :count kits and tools still use this entry, such as :names. Remove it there first.',
    'refused.key_taken' => 'The key :key is taken. Choose another key.',
    'refused.missing' => ':path is not in the catalogue. Pick a version that exists.',
    'refused.mixed_versions' => ':key is chosen at versions :first and :second. Choose one version.',
    'refused.not_relocatable' => 'This install step ships with the journal and cannot be copied. Copy the tool that uses it instead.',
    'refused.not_shipped' => 'Only the journal changes the entries it ships.',
    'refused.not_toolkit' => 'Only a toolkit changes by what goes in it. Copy this entry to give its programs new names.',
    'refused.platforms' => 'The install steps of this choice share no platform.',
    'refused.preview_changed' => 'The catalogue changed since you reviewed this. Review it again, then save.',
    'refused.program_missing' => ':step cannot offer :program as :name. Pick a program it installs, or keep the name of one the agent already has.',
    'refused.program_name' => ':name cannot be a program name. Use small letters, digits, dots, dashes or plus signs.',
    'refused.program_taken' => ':owner already offers the program :name. Choose another name.',
    'refused.program_twice' => 'The program :name comes from both :first and :second. Remove one of them.',
    'refused.release_file_digest' => 'The release file :member does not match the one its install step was reviewed with. Install the release again.',
    'refused.shipped' => 'This entry ships with the journal. Copy it to change it.',
    'refused.stale' => 'This entry changed since you opened it. Look again, then save.',
    'refused.too_large' => ':path goes over the catalogue\'s limits of 32 levels, 1,000 entries or 4,000 links.',
    'refused.wrong_type' => ':path is not the kind of entry its parent may name.',

    // ----------[ Resource ]----------

    'resource.created_notice' => ':name is created.',

    // ----------[ Running Work ]----------

    'running_work' => 'Builds the image with :toolkits',

    // ----------[ States ]----------

    'states.building' => 'Building',
    'states.failed' => 'Failed',
    'states.interrupted' => 'Stopped halfway',
    'states.partial' => 'Partly ready',
    'states.queued' => 'Waiting to build',
    'states.ready' => 'Ready',

    // ----------[ Title ]----------

    'title' => 'Toolkits',

    // ----------[ Tool Editor ]----------

    'tool_editor.from_archive' => 'Imported',
    'tool_editor.from_journal' => 'Journal',

    // ----------[ Tools ]----------

    'tools.empty_notice.text' => 'Make a tool from an install step, or import an archive.',
    'tools.empty_notice.title' => 'No tools yet',
    'tools.tab_line' => 'A tool is one command, and the install step that puts it on an image.',
    'tools.way_line' => 'Give agents a command from an install step.',

    // ----------[ Types ]----------

    'types.step' => 'Install step',
    'types.tool' => 'Tool',
    'types.toolkit' => 'Toolkit',

    // ----------[ Usage ]----------

    'usage.images' => '{0} Not used|{1} 1 use|[2,*] :count uses',
    'usage.toolkits' => '{0} Not used|{1} 1 toolkit|[2,*] :count toolkits',

    // ----------[ Views ]----------

    'views.toolkits' => 'Toolkits',
    'views.tools' => 'Tools',
];
