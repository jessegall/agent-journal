<?php

declare(strict_types=1);

return [
    // ----------[ Actions ]----------

    'actions.archive' => 'New tool from an archive',
    'actions.copy' => 'Copy',
    'actions.create' => 'New toolkit',
    'actions.edit' => 'Edit',
    'actions.new_tool' => 'New tool',
    'actions.remove' => 'Remove',
    'actions.remove_question' => 'Remove :name?',
    'actions.removed' => 'Toolkit removed',

    // ----------[ And ]----------

    'and' => ' and ',

    // ----------[ Archive ]----------

    'archive.checked' => 'SHA-256 verified · :commands ready to save',
    'archive.checking' => 'Downloading the archive and checking it',
    'archive.refused' => 'This archive cannot be used.',
    'archive.save' => 'Save',
    'archive.saved' => '{1} 1 tool saved · Add it to a toolkit|[2,*] :count tools saved · Add them to a toolkit',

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

    // ----------[ Domain ]----------

    'domain.description' => 'Choose the command-line programs agents start with.',
    'domain.title' => 'Toolkits',

    // ----------[ Editor ]----------

    'editor.copy_note' => 'Editable copy · Not updated with the journal',
    'editor.copy_of' => 'Copy of :name',
    'editor.edit_note' => 'Images keep their saved version until updated',
    'editor.saved' => 'Saved',

    // ----------[ Empty Notice ]----------

    'empty_notice.text' => 'Your toolkits',
    'empty_notice.title' => 'No toolkits here',

    // ----------[ Filters ]----------

    'filters.all_images' => 'All',
    'filters.failed_images' => 'Failed',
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
    'frontend.archive.line' => 'Prebuilt programs · Checked before unpacking · Nothing is run',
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
    'frontend.editor.empty' => 'Add or create a tool',
    'frontend.editor.gives' => 'Gives :commands',
    'frontend.editor.held' => 'In this toolkit',
    'frontend.editor.name' => 'Name',
    'frontend.editor.new_mark' => 'New',
    'frontend.editor.new_tool' => 'New tool',
    'frontend.editor.no_tool' => 'No tool has “:words”',
    'frontend.editor.none' => 'No matches for “:words”',
    'frontend.editor.none_to_add' => 'No toolkits to add',
    'frontend.editor.others' => 'Add a tool',
    'frontend.editor.save' => 'Save',
    'frontend.editor.search_tools' => 'Search tools',
    'frontend.editor.take_out' => 'Take out :name',
    'frontend.image_editor.add' => 'Add',
    'frontend.image_editor.add_to' => 'Add to :name',
    'frontend.image_editor.add_toolkit' => 'Add toolkit',
    'frontend.image_editor.added' => 'Added',
    'frontend.image_editor.back' => 'Back',
    'frontend.image_editor.build' => 'Build',
    'frontend.image_editor.building' => 'Building',
    'frontend.image_editor.cancel' => 'Cancel',
    'frontend.image_editor.catalogue' => 'Catalogue',
    'frontend.image_editor.check' => 'Check',
    'frontend.image_editor.check_hint' => 'kubectx --help',
    'frontend.image_editor.custom' => 'Custom',
    'frontend.image_editor.dockerfile' => 'Dockerfile',
    'frontend.image_editor.drop' => 'Drop or pick a toolkit',
    'frontend.image_editor.edit_tool' => 'Edit Dockerfile tool',
    'frontend.image_editor.failed' => 'Build failed',
    'frontend.image_editor.keeps' => 'Last good build · Used at next container start',
    'frontend.image_editor.kind' => 'Image',
    'frontend.image_editor.name' => 'Image name',
    'frontend.image_editor.new_tool' => 'New Dockerfile tool',
    'frontend.image_editor.no_match' => 'No matches',
    'frontend.image_editor.no_profiles' => 'No profiles',
    'frontend.image_editor.rebuild' => 'Rebuild',
    'frontend.image_editor.remove' => 'Remove',
    'frontend.image_editor.retry' => 'Retry',
    'frontend.image_editor.save' => 'Save',
    'frontend.image_editor.search' => 'Search tools',
    'frontend.image_editor.test' => 'Test build',
    'frontend.image_editor.tool_name' => 'Name',
    'frontend.image_editor.toolkits' => 'Toolkits',
    'frontend.image_editor.undo' => 'Undo',
    'frontend.image_editor.used_by' => 'Used by',
    'frontend.tool.add' => 'Add to toolkit',
    'frontend.tool.add_command' => 'Add command',
    'frontend.tool.back' => 'Back',
    'frontend.tool.back_label' => 'Back to the toolkit',
    'frontend.tool.cancel' => 'Cancel',
    'frontend.tool.choose_step' => 'Choose an install step',
    'frontend.tool.command' => 'Command',
    'frontend.tool.command_needed' => 'At least one command required',
    'frontend.tool.commands' => 'Commands',
    'frontend.tool.commands_hint' => 'Commands agents use and their programs',
    'frontend.tool.create' => 'Create',
    'frontend.tool.fix' => 'Fix marked fields',
    'frontend.tool.for' => 'For :name',
    'frontend.tool.for_new' => 'For the new toolkit',
    'frontend.tool.gives' => 'Gives :commands',
    'frontend.tool.in_base' => ':name is in the base image · Choose another command',
    'frontend.tool.name' => 'Name',
    'frontend.tool.name_needed' => 'Tool name required',
    'frontend.tool.name_placeholder' => 'ffmpeg',
    'frontend.tool.name_taken' => ':name already exists · Choose another name',
    'frontend.tool.probe' => 'Check',
    'frontend.tool.probe_hint' => 'Run after installation to check each command',
    'frontend.tool.remove_command' => 'Take out :name',
    'frontend.tool.runs' => 'runs',
    'frontend.tool.step' => 'Installed by',
    'frontend.tool.step_hint' => 'Install programs from the journal or an imported archive',
    'frontend.tool.step_placeholder' => 'Choose an install step',
    'frontend.tool.taken' => ':name belongs to another tool · Choose another command',
    'frontend.tool.title' => 'New tool',
    'frontend.tool.twice' => 'Duplicate command :name · Choose another command',

    // ----------[ Groups ]----------

    'groups.build' => 'Build',
    'groups.cloud' => 'Cloud',
    'groups.containers' => 'Containers',
    'groups.custom' => 'Custom',
    'groups.databases' => 'Databases',
    'groups.languages' => 'Languages',

    // ----------[ Image States ]----------

    'image_states.building' => 'Building',
    'image_states.failed' => 'Failed',
    'image_states.not_built' => 'Not built',
    'image_states.ready' => 'Ready',

    // ----------[ Images ]----------

    'images.bare' => 'No toolkits',

    // ----------[ Images Page ]----------

    'images_page.added' => '+ :name',
    'images_page.built' => 'Built :when',
    'images_page.delete_question' => 'Delete :name?',
    'images_page.deleted' => 'Image deleted',
    'images_page.empty_text' => 'An image is a set of toolkits agents start on. Make one with New image.',
    'images_page.empty_title' => 'No images yet',
    'images_page.from_archive' => 'From a release archive',
    'images_page.from_journal' => 'Shipped with the journal',
    'images_page.in_base' => 'In the agent image',
    'images_page.line' => '{0} :state · No toolkits|{1} :state · 1 toolkit|[2,*] :state · :count toolkits',
    'images_page.new' => 'New image',
    'images_page.new_name' => 'New image',
    'images_page.not_built' => 'Not built',
    'images_page.removed' => '− :name',
    'images_page.tab_line' => 'Images of toolkits that profiles pick',
    'images_page.way_line' => 'Combine toolkits for a profile',

    // ----------[ Landing ]----------

    'landing.tab_line' => 'Commands for an image',
    'landing.way_line' => 'Group tools in a toolkit',

    // ----------[ List ]----------

    'list.base_line' => 'In the base image · :commands',
    'list.custom_line' => 'Custom · :commands',
    'list.custom_summary' => '{0} Custom|{1} Custom · 1 command|[2,*] Custom · :count commands',
    'list.summary' => '{0} No commands|{1} 1 command|[2,*] :count commands',
    'list.tool_line' => ':step · :commands',

    // ----------[ Mcp ]----------

    'mcp.tools.images_build.done' => 'Built an image',
    'mcp.tools.archive.description' => 'Takes a custom toolkit out of the list. It is refused while an image or another toolkit has it.',
    'mcp.tools.archive.toolkit' => 'The key of the toolkit.',
    'mcp.tools.archive.version' => 'The version you read it at.',
    'mcp.tools.copy.commands' => 'For a tool only: each of its commands with the new name the copy gives it.',
    'mcp.tools.copy.description' => 'Copies a toolkit, or a tool whose commands need other names. A copy is not updated with the journal.',
    'mcp.tools.copy.name' => 'The name of the copy.',
    'mcp.tools.copy.toolkit' => 'The key of the toolkit or tool to copy.',
    'mcp.tools.create.contents' => 'The tools and toolkits in it, each by its key from toolkits_index.',
    'mcp.tools.create.description' => 'Makes a toolkit of tools and other toolkits. It is on no image until one adds it on the Toolkits page.',
    'mcp.tools.create.name' => 'What a user calls it, such as Data work.',
    'mcp.tools.images_add_tool.check' => 'The command that proves it works, such as rsync --version. Its first word is what agents type.',
    'mcp.tools.images_add_tool.description' => 'Adds a tool no toolkit has to an image, installed by your own Dockerfile lines. Build the image after it.',
    'mcp.tools.images_add_tool.image' => 'The id of the image, as toolkit_images_index gives it.',
    'mcp.tools.images_add_tool.lines' => 'The Dockerfile lines that install it as root, such as RUN apt-get update && apt-get install -y rsync.',
    'mcp.tools.images_add_tool.name' => 'What a user calls it, such as rsync.',
    'mcp.tools.images_add_tool.toolkit' => 'The key of the custom toolkit it changes. Leave it out for a new tool.',
    'mcp.tools.images_build.description' => 'Builds an image as its toolkits are now, also when that failed before. The status in the answer is ready at once when the same toolkits were built already. Agents take the last good build at their next container start.',
    'mcp.tools.images_build.image' => 'The id of the image, as toolkit_images_index gives it.',
    'mcp.tools.images_create.description' => 'Makes an image of toolkits that a profile can pick. It is built only when you build it.',
    'mcp.tools.images_create.name' => 'What a user calls it, such as Web tools.',
    'mcp.tools.images_create.toolkits' => 'The toolkits in it, each by its key from toolkits_index.',
    'mcp.tools.images_delete.description' => 'Deletes an image. It is refused while a profile picks it; agents that run on it go on.',
    'mcp.tools.images_delete.image' => 'The id of the image, as toolkit_images_index gives it.',
    'mcp.tools.images_index.description' => 'Lists the images agents start on, with their toolkits, the profiles that use them and why a build failed.',
    'mcp.tools.images_update.description' => 'Renames an image or changes its toolkits. Changes need a good build before a container can start on them.',
    'mcp.tools.images_update.image' => 'The id of the image, as toolkit_images_index gives it.',
    'mcp.tools.images_update.name' => 'A new name. Leave it out to keep the name.',
    'mcp.tools.images_update.toolkits' => 'Every toolkit in it after the change, each by its key, in order. Leave it out to keep them.',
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

    'reader.about_base' => 'Already in the base image',
    'reader.about_local' => 'Custom',
    'reader.about_shipped' => 'Included and updated with the journal',
    'reader.base' => 'the base image',
    'reader.check' => 'Check',
    'reader.details' => 'Details',
    'reader.dockerfile' => 'Dockerfile',
    'reader.downloads' => 'Downloads',
    'reader.folder' => 'Folder',
    'reader.gives' => 'Agent commands: :commands',
    'reader.images' => 'Used by',
    'reader.images_base' => 'Available to all agents',
    'reader.images_none' => 'Not used yet',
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
    'refused.empty_image' => 'Add a toolkit before you build this image.',
    'refused.exports' => 'Give every program of the tool a new name, and only those.',
    'refused.image_in_use' => '{1} The profile :names starts on this image. Pick another image there first.|[2,*] The profiles :names start on this image. Pick another image there first.',
    'refused.image_not_built' => 'The image :name has no good build yet. Build it, or choose another image.',
    'refused.in_use' => '{1} :names still uses this entry. Remove it there first.|[2,*] :count kits and tools still use this entry, such as :names. Remove it there first.',
    'refused.key_taken' => 'The key :key is taken. Choose another key.',
    'refused.missing' => ':path is not in the catalogue. Pick a version that exists.',
    'refused.mixed_versions' => ':key is chosen at versions :first and :second. Choose one version.',
    'refused.not_custom_tool' => 'Only a tool made here of Dockerfile lines can be edited here.',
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

    'resource.created_notice' => ':name created',
    'resource.image_created' => ':name created',

    // ----------[ Running Work ]----------

    'running_work' => 'Builds the image with :toolkits',

    // ----------[ States ]----------

    'states.building' => 'Building',
    'states.failed' => 'Failed',
    'states.interrupted' => 'Stopped halfway',
    'states.partial' => 'Partly ready',
    'states.queued' => 'Waiting to build',
    'states.ready' => 'Ready',

    // ----------[ Test States ]----------

    'test_states.failed' => 'Test failed',
    'test_states.passed' => 'Test passed',
    'test_states.running' => 'Test build…',

    // ----------[ Title ]----------

    'title' => 'Toolkits',

    // ----------[ Tool Editor ]----------

    'tool_editor.from_archive' => 'Imported',
    'tool_editor.from_journal' => 'Journal',

    // ----------[ Tools ]----------

    'tools.empty_notice.text' => 'Create a tool or import an archive',
    'tools.empty_notice.title' => 'No tools yet',
    'tools.tab_line' => 'A command and its install step',
    'tools.way_line' => 'Add an agent command',

    // ----------[ Types ]----------

    'types.step' => 'Install step',
    'types.tool' => 'Tool',
    'types.toolkit' => 'Toolkit',

    // ----------[ Usage ]----------

    'usage.images' => '{0} Not used|{1} 1 use|[2,*] :count uses',
    'usage.toolkits' => '{0} Not used|{1} 1 toolkit|[2,*] :count toolkits',

    // ----------[ Views ]----------

    'views.images' => 'Images',
    'views.toolkits' => 'Toolkits',
    'views.tools' => 'Tools',

    // ----------[ New Agent Image ]----------

    'new_agent_image.empty' => 'From the profile',
    'new_agent_image.label' => 'Image',
];
