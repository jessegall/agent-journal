<?php

declare(strict_types=1);

return [
    // ----------[ Image ]----------

    'image.retried' => 'Building again.',
    'image.retry' => 'Retry',
    'image.saved' => 'Saved. Building the image.',
    'image.clash' => '{1} :commands comes from two toolkits. Take one of them out.|[2,*] :commands come from two toolkits. Take one of them out.',
    'image.base' => 'Always there',
    'image.save' => 'Save :number · :toolkits',
    'image.step' => 'Step :step of :count',
    'image.keeping' => '{0} |{1} 1 running agent keeps what it started with.|[2,*] :count running agents keep what they started with.',
    'image.open_profile' => 'Open profile',
    'image.delete' => 'Delete',
    'image.delete_confirm' => 'Delete this image? New agents on :name start with the base image. Running agents keep what they started with.',
    'image.deleted' => 'The image of :name is deleted.',
    'image.menu' => 'More for :name',

    // ----------[ Frontend ]----------

    'frontend.image.earlier' => 'Go back to save :number',
    'frontend.image.details' => 'Details',
    'frontend.image.drop' => 'Drop it here',
    'frontend.image.drop_out' => 'Drop here to take it out',
    'frontend.image.leave_title' => 'Leave without saving?',
    'frontend.image.leave_line' => 'An image has changes that are not saved. They are lost when you leave.',
    'frontend.image.empty' => 'Only the base image so far. Drag a toolkit here to give these agents more commands.',
    'frontend.image.add_toolkit' => 'Add toolkit',
    'frontend.image.waiting' => 'Reading the toolkits',
    'frontend.image.search' => 'Search toolkits',
    'frontend.image.slot' => 'Drag a toolkit here',
    'frontend.image.order' => 'Arrange them as you like. The order changes nothing for agents.',
    'frontend.image.added' => 'Added',
    'frontend.image.held' => 'In image',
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
    'frontend.image.unsaved' => 'Not saved',
    'frontend.image.unsaved_line' => 'Agents don’t have this yet. Save to build it.',
    'frontend.image.restore' => 'Restore',
    'frontend.image.restore_named' => 'Restore save :number',
    'frontend.image.base' => 'Base image',
    'frontend.image.saves' => 'Saves',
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
    'frontend.editor.search' => 'Search toolkits and tools',
    'frontend.editor.held' => 'In this toolkit',
    'frontend.editor.others' => 'Add',
    'frontend.editor.none' => 'Nothing has “:words”',
    'frontend.editor.gives' => 'Gives :commands',
    'frontend.editor.choose' => 'Choose what goes in it',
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

    'usage.base' => 'In the base image',
    'usage.images' => '{0} Not used|{1} 1 use|[2,*] :count uses',

    // ----------[ Images ]----------

    'images.title' => 'Images',
    'images.line' => 'An image is what an agent starts with: the base image, and the toolkits you put on it. Each profile has one.',
    'images.hint' => 'Open one to change it, or drag a toolkit onto it.',
    'images.phone_hint' => 'Open one to change it.',
    'images.bare' => 'No toolkits',
    'images.base' => 'Base image',
    'images.description' => 'Image of :name: :toolkits, :state',
    'images.empty_notice.title' => 'No images yet',
    'images.empty_notice.text' => 'Choose a profile beside the list to give its agents toolkits.',
    'images.not_installed' => ':name couldn\'t be installed',
    'images.bare_profiles.title' => 'Profiles without an image',
    'images.new_image' => 'New image',
    'images.way_line' => 'Choose a profile and the toolkits its agents start with.',
    'images.new.profile_label' => 'Profile',
    'images.new.profile_placeholder' => 'Choose a profile',
    'images.new.new_profile' => 'New profile',

    // ----------[ Phone Tabs ]----------

    'phone_tabs.label' => 'Show',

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

    'landing.way_line' => 'Put tools together that you can drag onto an image.',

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

    // ----------[ Chooser ]----------

    'chooser.title' => 'Toolkits',
];
