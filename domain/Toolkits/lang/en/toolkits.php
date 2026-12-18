<?php

declare(strict_types=1);

return [
    // ----------[ Image ]----------

    'image.retried' => 'Building again.',
    'image.retry' => 'Retry',
    'image.saved' => 'Saved. Building the image.',
    'image.clash' => '{1} :commands comes from two toolkits. Take one of them out.|[2,*] :commands come from two toolkits. Take one of them out.',
    'image.base' => 'Always there',
    'image.save' => 'Build :number · :toolkits',
    'image.step' => 'Step :step of :count',
    'image.keeping' => '{0} |{1} 1 running agent keeps what it started with.|[2,*] :count running agents keep what they started with.',
    'image.open_profile' => 'Open profile',
    'image.delete' => 'Delete',
    'image.delete_confirm' => 'Delete this image? New agents on :name start with the base image. Running agents keep what they started with.',
    'image.deleted' => 'The image of :name is deleted.',
    'image.menu' => 'More for :name',
    'image.building' => 'Building the image. New agents wait until it is done.',
    'image.installing' => 'Installing :name. New agents wait until it is done.',
    'image.failed' => 'New agents can\'t start. The image couldn\'t be built.',
    'image.not_installed' => 'New agents can\'t start. :name couldn\'t be installed.',

    // ----------[ Frontend ]----------

    'frontend.image.earlier' => 'Go back to build :number',
    'frontend.image.details' => 'Details',
    'frontend.image.drop' => 'Drop to add :name',
    'frontend.image.drop_line' => 'It goes on top of the others.',
    'frontend.image.drop_out' => 'Drop here to take it out',
    'frontend.image.leave_title' => 'Leave without saving?',
    'frontend.image.leave_line' => 'An image has changes that are not saved. They are lost when you leave.',
    'frontend.image.empty' => 'Drag toolkits here',
    'frontend.image.empty_line' => 'Or press Add on a toolkit beside this.',
    'frontend.image.add_toolkit' => 'Add toolkit',
    'frontend.image.waiting' => 'Reading the toolkits',
    'frontend.image.search' => 'Search toolkits',
    'frontend.image.slot' => 'Drag another toolkit here',
    'frontend.image.order' => 'Arrange them as you like. The order changes nothing for agents.',
    'frontend.image.added' => 'Added',
    'frontend.image.held' => 'On the image',
    'frontend.image.in_base' => 'In the base image',
    'frontend.image.drag_hint' => 'Drag to the image',
    'frontend.image.drag_add' => '+ Add to the image',
    'frontend.image.drag_out' => 'Take out',
    'frontend.image.all' => 'All',
    'frontend.image.not_added' => 'Not added',
    'frontend.image.show' => 'Show',
    'frontend.image.eyebrow' => 'Image',
    'frontend.image.on_image' => 'On this image',
    'frontend.image.base_only' => 'Base image only',
    'frontend.image.one_toolkit' => '1 toolkit',
    'frontend.image.toolkits' => ':count toolkits',
    'frontend.image.one_command' => '1 command',
    'frontend.image.commands' => ':count commands',
    'frontend.image.stack_count' => ':toolkits · :commands',
    'frontend.image.cancel' => 'Cancel',
    'frontend.image.add' => 'Add',
    'frontend.image.add_named' => 'Add :name',
    'frontend.image.renew' => 'Update',
    'frontend.image.grip' => 'Move :name with the arrow keys',
    'frontend.image.more' => 'More for :name',
    'frontend.image.take_out' => 'Take out :name',
    'frontend.image.open' => 'Open toolkit',
    'frontend.image.up' => 'Move up',
    'frontend.image.down' => 'Move down',
    'frontend.image.remove' => 'Remove',
    'frontend.image.taken_out' => 'Taken out',
    'frontend.image.put_back' => 'Put back',
    'frontend.image.adds' => 'Adds',
    'frontend.image.takes_away' => 'Takes away',
    'frontend.image.same' => 'Agents keep the same commands.',
    'frontend.image.discard' => 'Discard',
    'frontend.image.save' => 'Save',
    'frontend.image.restore' => 'Restore',
    'frontend.image.restore_named' => 'Restore build :number',
    'frontend.image.base' => 'Base image',
    'frontend.image.saves' => 'Builds',
    'frontend.image.in_use' => 'in use',
    'frontend.placement.add' => 'Add to image',
    'frontend.placement.add_to' => 'Add to :name',
    'frontend.placement.has' => 'Has it',
    'frontend.editor.create' => 'Create',
    'frontend.editor.save' => 'Save',
    'frontend.editor.create_title' => 'New toolkit',
    'frontend.editor.copy_title' => 'Copy toolkit',
    'frontend.editor.edit_title' => 'Edit toolkit',
    'frontend.editor.cancel' => 'Cancel',
    'frontend.editor.waiting' => 'Reading the toolkits',
    'frontend.editor.name' => 'Name',
    'frontend.editor.held' => 'In this toolkit',
    'frontend.editor.others' => 'Add a tool',
    'frontend.editor.empty' => 'Add a tool below, or make a new one.',
    'frontend.editor.new_tool' => 'New tool',
    'frontend.editor.new_mark' => 'New',
    'frontend.editor.add_named' => 'Add :name',
    'frontend.editor.take_out' => 'Take out :name',
    'frontend.editor.search_tools' => 'Search tools',
    'frontend.editor.no_tool' => 'No tool has “:words”',
    'frontend.editor.none' => 'Nothing has “:words”',
    'frontend.editor.gives' => 'Gives :commands',
    'frontend.editor.choose' => 'Choose what goes in it',
    'frontend.tool.title' => 'New tool',
    'frontend.tool.for' => 'For :name',
    'frontend.tool.for_new' => 'For the new toolkit',
    'frontend.tool.back' => 'Back',
    'frontend.tool.back_label' => 'Back to the toolkit',
    'frontend.tool.cancel' => 'Cancel',
    'frontend.tool.create' => 'Create',
    'frontend.tool.add' => 'Add to toolkit',
    'frontend.tool.waiting' => 'Reading the install steps',
    'frontend.tool.name' => 'Name',
    'frontend.tool.name_placeholder' => 'ffmpeg',
    'frontend.tool.step' => 'Installed by',
    'frontend.tool.step_placeholder' => 'Choose an install step',
    'frontend.tool.step_hint' => 'The install step puts the programs on the image. Steps come with the journal or from an archive you imported.',
    'frontend.tool.commands' => 'Commands',
    'frontend.tool.commands_hint' => 'What agents type, and the program of the step it runs.',
    'frontend.tool.command' => 'Command',
    'frontend.tool.runs' => 'runs',
    'frontend.tool.add_command' => 'Add command',
    'frontend.tool.remove_command' => 'Take out :name',
    'frontend.tool.check' => 'Check',
    'frontend.tool.check_hint' => 'Run once after the install, to prove each command works.',
    'frontend.tool.name_taken' => 'A tool named :name exists. Choose another name.',
    'frontend.tool.in_base' => ':name is in the base image already. Name the command differently.',
    'frontend.tool.taken' => ':name comes from another tool. Name the command differently.',
    'frontend.tool.twice' => ':name stands twice. Name the command differently.',
    'frontend.tool.choose_step' => 'Choose how it is installed.',
    'frontend.tool.name_needed' => 'Name the tool.',
    'frontend.tool.command_needed' => 'Give it at least one command.',
    'frontend.tool.fix' => 'Fix the marked fields.',
    'frontend.tool.gives' => 'Gives :commands',
    'frontend.archive.title' => 'New tool from an archive',
    'frontend.archive.line' => 'One download of ready-made programs. It is checked before anything is unpacked, and nothing in it is run.',
    'frontend.archive.name' => 'Name',
    'frontend.archive.platform' => 'Platform',
    'frontend.archive.url' => 'Archive link',
    'frontend.archive.url_hint' => 'A .zip or .tar.gz file of at most 500 MB',
    'frontend.archive.sha256' => 'SHA-256',
    'frontend.archive.sha256_hint' => 'From the release page',
    'frontend.archive.programs' => 'Programs in the archive',
    'frontend.archive.member' => 'File in the archive',
    'frontend.archive.command' => 'Command',
    'frontend.archive.arguments' => 'Check with',
    'frontend.archive.name_placeholder' => 'DuckDB',
    'frontend.archive.member_placeholder' => 'duckdb',
    'frontend.archive.command_placeholder' => 'duckdb',
    'frontend.archive.arguments_placeholder' => '--version',
    'frontend.archive.add' => 'Add a program',
    'frontend.archive.cancel' => 'Cancel',
    'frontend.archive.verification' => 'Check archive',
    'frontend.archive.save' => 'Save',
    'frontend.image.create' => 'Create',
    'frontend.image.create_needs' => 'Choose a profile and at least one toolkit.',
    'frontend.image.every_profile' => 'Every profile has an image. Make a new profile to add another.',

    // ----------[ Blocks ]----------

    'blocks.clash' => ':command comes from :name too. Keep one of them.',
    'blocks.includes' => 'Includes :names.',
    'blocks.shared' => '{1} :commands is in :name too, and installed once.|[2,*] :commands are in :name too, and installed once.',
    'blocks.newer' => 'Version :version updates what it installs.',
    'blocks.newer_adds' => 'Version :version adds :added.',
    'blocks.newer_removes' => 'Version :version takes away :removed.',
    'blocks.newer_changes' => 'Version :version adds :added and takes away :removed.',
    'blocks.left_out' => ':commands left out',
    'blocks.not_installed' => 'Not installed',
    'blocks.installing' => 'Installing',
    'blocks.installed' => 'Installed',

    // ----------[ And ]----------

    'and' => ' and ',

    // ----------[ States ]----------

    'states.queued' => 'Waiting to build',
    'states.building' => 'Building',
    'states.ready' => 'Ready',
    'states.partial' => 'Partly ready',
    'states.failed' => 'Failed',
    'states.interrupted' => 'Stopped halfway',

    // ----------[ Usage ]----------

    'usage.images' => '{0} Not used|{1} 1 use|[2,*] :count uses',
    'usage.toolkits' => '{0} Not used|{1} 1 toolkit|[2,*] :count toolkits',

    // ----------[ List ]----------

    'list.custom_line' => 'Custom · :commands',
    'list.base_line' => 'In the base image · :commands',
    'list.tool_line' => ':step · :commands',
    'list.summary' => '{0} No commands|{1} 1 command|[2,*] :count commands',
    'list.custom_summary' => '{0} Custom|{1} Custom · 1 command|[2,*] Custom · :count commands',

    // ----------[ Images ]----------

    'images.bare' => 'No toolkits',
    'images.empty_notice.title' => 'No images yet',
    'images.empty_notice.text' => 'Choose a profile beside the list to give its agents toolkits.',
    'images.not_installed' => ':name couldn\'t be installed',
    'images.bare_profiles.title' => 'Profiles without an image',
    'images.new_image' => 'New image',
    'images.way_line' => 'Choose a profile and the toolkits its agents get.',
    'images.tab_line' => 'An image is what the agents on a profile start with.',
    'images.new.profile_label' => 'Profile',
    'images.new.profile_placeholder' => 'Choose a profile',
    'images.new.profile_hint' => 'New agents on this profile start with the image.',
    'images.new.new_profile' => 'New profile',

    // ----------[ Domain ]----------

    'domain.description' => 'Choose the command-line programs each profile gives its agents.',
    'domain.title' => 'Toolkits',

    // ----------[ Refused ]----------

    'refused.build_ready' => 'This build passed every check. There is nothing to retry.',
    'refused.catalog_collision' => 'This release ships :key, which a local entry already uses. Copy that entry under another key and archive it.',
    'refused.catalog_damaged' => 'The catalogue this release ships is damaged at :key. Install the release again.',
    'refused.cycle' => ':path names itself again. Take the last link out.',
    'refused.definition_keys' => 'This definition holds keys its type does not have, or misses some.',
    'refused.missing' => ':path is not in the catalogue. Pick a version that exists.',
    'refused.mixed_versions' => ':key is chosen at versions :first and :second. Choose one version.',
    'refused.platforms' => 'The install steps of this choice share no platform.',
    'refused.not_shipped' => 'Only the journal changes the entries it ships.',
    'refused.preview_changed' => 'The catalogue changed since you reviewed this. Review it again, then save.',
    'refused.profile_unavailable' => 'This profile is not available. Choose another profile.',
    'refused.program_missing' => ':step cannot offer :program as :name. Pick a program it installs, or keep the name of one the agent already has.',
    'refused.program_name' => ':name cannot be a program name. Use small letters, digits, dots, dashes or plus signs.',
    'refused.program_taken' => ':owner already offers the program :name. Choose another name.',
    'refused.program_twice' => 'The program :name comes from both :first and :second. Remove one of them.',
    'refused.not_toolkit' => 'Only a toolkit changes by what goes in it. Copy this entry to give its programs new names.',
    'refused.too_large' => ':path goes over the catalogue\'s limits of 32 levels, 1,000 entries or 4,000 links.',
    'refused.wrong_type' => ':path is not the kind of entry its parent may name.',
    'refused.argument' => 'An argument of :pin is longer than 256 bytes or holds a control character.',
    'refused.archived' => 'This entry is archived. Copy it to make a new one.',
    'refused.exports' => 'Give every program of the tool a new name, and only those.',
    'refused.in_use' => '{1} :names still uses this entry. Remove it there first.|[2,*] :count kits and tools still use this entry, such as :names. Remove it there first.',
    'refused.key_taken' => 'The key :key is taken. Choose another key.',
    'refused.no_build' => 'This profile has no toolkits, so there is nothing to build.',
    'refused.no_choice' => 'This profile has no saved choice :number. Pick one from its history.',
    'refused.no_draft' => 'There is no draft to discard. Reload to see the profile as it is.',
    'refused.not_relocatable' => 'This install step ships with the journal and cannot be copied. Copy the tool that uses it instead.',
    'refused.release_file_digest' => 'The release file :member does not match the one its install step was reviewed with. Install the release again.',
    'refused.build_pending' => 'The programs of this agent are being installed. The message is sent once they are ready.',
    'refused.build_failed' => 'The programs of the profile :profile could not be installed. Build them again or turn off its toolkits.',
    'refused.shipped' => 'This entry ships with the journal. Copy it to change it.',
    'refused.stale' => 'This entry changed since you opened it. Look again, then save.',

    // ----------[ Archive ]----------

    'archive.checking' => 'Downloading the archive and checking it',
    'archive.checked' => 'The SHA-256 matches, and :commands can be saved.',
    'archive.refused' => 'This archive cannot be used.',
    'archive.save' => 'Save',
    'archive.saved' => '{1} Saved as a tool. Put it in a toolkit to use it.|[2,*] Saved as :count tools. Put them in a toolkit to use them.',

    // ----------[ Archive Refused ]----------

    'archive_refused.unreadable' => 'This is no ZIP or tar.gz file, or it is damaged or locked with a password.',
    'archive_refused.too_large' => 'The archive is larger than a tool may be: 500 MB packed, 1 GB unpacked.',
    'archive_refused.outside' => 'The archive holds :path, which points outside its folder. Archives with such files are refused.',
    'archive_refused.missing' => ':path is not in the archive. It holds: :members.',
    'archive_refused.not_public' => 'Use an https:// link to a public site.',
    'archive_refused.unreachable' => 'The link gives no file. Check it in a browser.',
    'archive_refused.digest' => 'The file’s SHA-256 starts with :found, not :given. Check the link and the SHA-256 the release page gives.',
    'archive_refused.architecture' => ':path is not a program for :platform. Choose the archive made for it.',
    'archive_refused.sha256' => 'A SHA-256 is 64 letters and digits, from a to f and 0 to 9.',
    'archive_refused.member' => 'Name the file in the archive.',
    'archive_refused.command' => 'A command has small letters, digits, dots and dashes, and no spaces.',
    'archive_refused.not_checked' => 'Check the archive first, then save it.',

    // ----------[ Title ]----------

    'title' => 'Toolkits',

    // ----------[ Landing ]----------

    'landing.way_line' => 'Put tools together under one name.',
    'landing.tab_line' => 'A toolkit is a set of commands you can add to an image.',

    // ----------[ Tools ]----------

    'tools.way_line' => 'Give agents a command from an install step.',
    'tools.tab_line' => 'A tool is one command, and the install step that puts it on an image.',
    'tools.empty_notice.title' => 'No tools yet',
    'tools.empty_notice.text' => 'Make a tool from an install step, or import an archive.',

    // ----------[ Tool Editor ]----------

    'tool_editor.created' => 'Tool created.',
    'tool_editor.from_journal' => 'Journal',
    'tool_editor.from_archive' => 'Imported',

    // ----------[ Reader ]----------

    'reader.version' => 'version :number',
    'reader.versions' => 'Versions',
    'reader.about_shipped' => 'Comes with the journal and is updated with it.',
    'reader.about_base' => 'Everything in it is in the base image already.',
    'reader.about_local' => 'Custom.',
    'reader.gives' => 'Gives agents :commands.',
    'reader.key' => 'Key',
    'reader.details' => 'Details',
    'reader.tools' => 'Tools',
    'reader.includes' => 'Includes',
    'reader.images' => 'Images',
    'reader.images_none' => 'No image uses it yet.',
    'reader.images_base' => 'Every image has these commands already: they are in the base image.',
    'reader.installed_by' => 'Installed by',
    'reader.installs' => 'Installs',
    'reader.base' => 'the base image',
    'reader.check' => 'Check',
    'reader.in_kits' => 'Toolkits',
    'reader.folder' => 'Folder',
    'reader.downloads' => 'Downloads',
    'reader.platforms' => 'Platforms',
    'reader.needs' => 'Needs',
    'reader.needs_nothing' => 'Nothing',
    'reader.step_tools' => 'Tools from this step',

    // ----------[ Actions ]----------

    'actions.archive' => 'New tool from an archive',
    'actions.copy' => 'Copy',
    'actions.edit' => 'Edit',
    'actions.create' => 'New toolkit',
    'actions.new_tool' => 'New tool',

    // ----------[ Editor ]----------

    'editor.copy_of' => 'Copy of :name',
    'editor.copy_note' => 'The copy is yours to change. It is not updated with the journal.',
    'editor.edit_note' => 'Images that have it keep the version they were saved with until you update them.',
    'editor.saved' => 'Saved.',

    // ----------[ Mark ]----------

    'mark.request' => 'Toolkit request',

    // ----------[ Mcp ]----------

    'mcp.tools.index.description' => 'Lists the toolkits, or the tools that can go in one, with the commands each gives and what is in it.',
    'mcp.tools.images.description' => 'Lists the image of every profile: the toolkits on it, the commands they add to those every image has, and whether it is ready.',
    'mcp.tools.create.description' => 'Makes a toolkit of tools and other toolkits. It is on no image until you put it on one with toolkits_save.',
    'mcp.tools.create.name' => 'What a user calls it, such as Data work.',
    'mcp.tools.create.contents' => 'The tools and toolkits in it, each by its key from toolkits_index.',
    'mcp.tools.update.description' => 'Changes a custom toolkit, as its next version. Images that have it keep the version they were saved with.',
    'mcp.tools.update.toolkit' => 'The key of the toolkit.',
    'mcp.tools.update.version' => 'The version you read it at.',
    'mcp.tools.update.name' => 'A new name. Leave it out to keep the name.',
    'mcp.tools.update.contents' => 'Everything that is in it after the change, each by its key.',
    'mcp.tools.copy.description' => 'Copies a toolkit, or a tool whose commands need other names. A copy is not updated with the journal.',
    'mcp.tools.copy.toolkit' => 'The key of the toolkit or tool to copy.',
    'mcp.tools.copy.name' => 'The name of the copy.',
    'mcp.tools.copy.commands' => 'For a tool only: each of its commands with the new name the copy gives it.',
    'mcp.tools.archive.description' => 'Takes a custom toolkit out of the list. It is refused while an image or another toolkit has it.',
    'mcp.tools.archive.toolkit' => 'The key of the toolkit.',
    'mcp.tools.archive.version' => 'The version you read it at.',
    'mcp.tools.save.description' => 'Puts exactly these toolkits on the image of a profile and builds it. New agents of the profile start on it once it is ready; running agents keep what they started with.',
    'mcp.tools.save.profile' => 'The number of the profile.',
    'mcp.tools.save.version' => 'The version of the image you read in toolkit_images_index; 0 for one that was never saved.',
    'mcp.tools.save.toolkits' => 'Every toolkit on the image after the save, each by its key, or as key@version to keep an older one.',
    'mcp.tools.retry.description' => 'Builds the image of a profile again after its build failed or stopped.',
    'mcp.tools.retry.profile' => 'The number of the profile.',

    // ----------[ Resource ]----------

    'resource.created_notice' => ':name is created.',

    // ----------[ Running Work ]----------

    'running_work' => 'Builds the image of :profile',

    // ----------[ Empty Notice ]----------

    'empty_notice.title' => 'No toolkits here',
    'empty_notice.text' => 'Toolkits you make show in this list.',

    // ----------[ Filters ]----------

    'filters.toolkits' => 'Toolkits',
    'filters.tools' => 'Tools',
    'filters.local' => 'Custom',

    // ----------[ Types ]----------

    'types.toolkit' => 'Toolkit',
    'types.tool' => 'Tool',
    'types.step' => 'Install step',

    // ----------[ Views ]----------

    'views.images' => 'Images',
    'views.toolkits' => 'Toolkits',
    'views.tools' => 'Tools',

    // ----------[ Chooser ]----------

    'chooser.title' => 'Toolkits',
];
