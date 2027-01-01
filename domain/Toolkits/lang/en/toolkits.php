<?php

declare(strict_types=1);

return [
    // ----------[ Actions ]----------

    'actions.archive' => 'New tool from archive',
    'actions.create' => 'New toolkit',
    'actions.new_tool' => 'New tool',
    'actions.remove_question' => 'Delete :name?',
    'actions.removed' => 'Toolkit deleted',

    // ----------[ And ]----------

    'and' => ' and ',

    // ----------[ Archive ]----------

    'archive.checked' => 'SHA-256 verified · :commands ready to save',
    'archive.checking' => 'Downloading and checking archive',
    'archive.refused' => 'This archive cannot be used.',
    'archive.saved' => '{1} 1 tool saved · Add it to a toolkit|[2,*] :count tools saved · Add them to a toolkit',

    // ----------[ Archive Refused ]----------

    'archive_refused.architecture' => ':path is not a program for :platform. Choose the archive made for it.',
    'archive_refused.command' => 'A command name can only have lowercase letters, digits, dots and dashes, and no spaces.',
    'archive_refused.digest' => 'The file\'s SHA-256 starts with :found, not :given. Check the link and the SHA-256 on the release page.',
    'archive_refused.member' => 'Enter the name of a file in the archive.',
    'archive_refused.missing' => ':path is not in the archive. It contains: :members.',
    'archive_refused.not_checked' => 'Check the archive first, then save it.',
    'archive_refused.not_public' => 'Use an https:// link to a public site.',
    'archive_refused.outside' => 'The archive holds :path, which points outside its folder. Archives with such files are refused.',
    'archive_refused.sha256' => 'A SHA-256 has 64 characters: 0–9 and a–f.',
    'archive_refused.too_large' => 'The archive is too large. The limit is 500 MB compressed and 1 GB unpacked.',
    'archive_refused.unfinished' => 'The check stopped early. Check the archive again.',
    'archive_refused.unreachable' => 'The link doesn\'t download a file. Check it in a browser.',
    'archive_refused.unreadable' => 'This is not a ZIP or tar.gz file, or it is damaged or password-protected.',

    // ----------[ Build ]----------

    'build.cut_off' => 'Build stopped before it finished, as Docker or the journal restarted.',

    // ----------[ Domain ]----------

    'domain.description' => 'Choose the command-line programs agents start with.',
    'domain.title' => 'Toolkits',

    // ----------[ Editor ]----------

    'editor.copy_note' => 'Editable copy · Not updated with the journal',
    'editor.copy_of' => 'Copy of :name',
    'editor.saved' => 'Saved',

    // ----------[ Empty Notice ]----------

    'empty_notice.text' => 'Sets of command-line tools for agents',
    'empty_notice.title' => 'No toolkits yet',

    // ----------[ Filters ]----------

    'filters.all_images' => 'All',
    'filters.failed_images' => 'Failed',
    'filters.local' => 'Custom',
    'filters.toolkits' => 'Toolkits',
    'filters.tools' => 'Tools',

    // ----------[ Frontend ]----------

    'frontend.archive.add' => 'Add program',
    'frontend.archive.arguments' => 'Check arguments',
    'frontend.archive.arguments_placeholder' => '--version',
    'frontend.archive.command' => 'Command',
    'frontend.archive.command_placeholder' => 'duckdb',
    'frontend.archive.line' => 'Prebuilt programs · Verified before unpacking',
    'frontend.archive.member' => 'Path in archive',
    'frontend.archive.member_placeholder' => 'duckdb',
    'frontend.archive.name' => 'Name',
    'frontend.archive.name_placeholder' => 'DuckDB',
    'frontend.archive.platform' => 'Platform',
    'frontend.archive.programs' => 'Programs',
    'frontend.archive.sha256' => 'SHA-256',
    'frontend.archive.sha256_hint' => 'From the release page',
    'frontend.archive.title' => 'New tool from archive',
    'frontend.archive.url' => 'Archive URL',
    'frontend.archive.url_hint' => '.zip or .tar.gz · Max 500 MB',
    'frontend.archive.verification' => 'Check archive',
    'frontend.editor.add_named' => 'Add :name',
    'frontend.editor.choose' => 'No tools selected',
    'frontend.editor.copy_title' => 'Copy toolkit',
    'frontend.editor.create' => 'Create',
    'frontend.editor.create_title' => 'New toolkit',
    'frontend.editor.edit_title' => 'Edit toolkit',
    'frontend.editor.empty' => 'Add or create a tool',
    'frontend.editor.gives' => 'Commands: :commands',
    'frontend.editor.held' => 'Included',
    'frontend.editor.name' => 'Name',
    'frontend.editor.new_mark' => 'New',
    'frontend.editor.new_tool' => 'New tool',
    'frontend.editor.no_tool' => 'No matches for “:words”',
    'frontend.editor.others' => 'Add tools',
    'frontend.editor.search_tools' => 'Search tools',
    'frontend.editor.take_out' => 'Remove :name',
    'frontend.image_editor.add' => 'Add',
    'frontend.image_editor.add_to' => 'Add to :name',
    'frontend.image_editor.add_toolkit' => 'Add toolkit',
    'frontend.image_editor.added' => 'Added',
    'frontend.image_editor.build' => 'Build',
    'frontend.image_editor.building' => 'Building',
    'frontend.image_editor.more_proposals' => 'Show more',
    'frontend.image_editor.catalogue' => 'Catalog',
    'frontend.image_editor.check' => 'Check',
    'frontend.image_editor.check_hint' => 'kubectx --help',
    'frontend.image_editor.custom' => 'Custom',
    'frontend.image_editor.dockerfile' => 'Dockerfile',
    'frontend.image_editor.drop' => 'Drag or choose a toolkit',
    'frontend.image_editor.edit_tool' => 'Edit custom tool',
    'frontend.image_editor.failed' => 'Build failed',
    'frontend.image_editor.keeps' => 'Agents use the last successful build',
    'frontend.image_editor.name' => 'Image name',
    'frontend.image_editor.new_tool' => 'New custom tool',
    'frontend.image_editor.new_tool_lines' => 'RUN apt-get update && apt-get install -y --no-install-recommends ',
    'frontend.image_editor.no_match' => 'No matches',
    'frontend.image_editor.no_profiles' => 'No profiles',
    'frontend.image_editor.rebuild' => 'Rebuild',
    'frontend.image_editor.search' => 'Search tools',
    'frontend.image_editor.test' => 'Test build',
    'frontend.image_editor.tool_name' => 'Name',
    'frontend.image_editor.toolkits' => 'Toolkits',
    'frontend.image_editor.type' => 'Image',
    'frontend.image_editor.undo' => 'Undo',
    'frontend.image_editor.used_by' => 'Used by',
    'frontend.proposal.reason_placeholder' => 'Reason',
    'frontend.tool.add' => 'Add to toolkit',
    'frontend.tool.add_command' => 'Add command',
    'frontend.tool.back_label' => 'Back to toolkit',
    'frontend.tool.command' => 'Command',
    'frontend.tool.commands' => 'Commands',
    'frontend.tool.commands_hint' => 'Commands agents use and their programs',
    'frontend.tool.create' => 'Create',
    'frontend.tool.for' => 'For :name',
    'frontend.tool.for_new' => 'For new toolkit',
    'frontend.tool.name' => 'Name',
    'frontend.tool.name_placeholder' => 'ffmpeg',
    'frontend.tool.probe' => 'Check',
    'frontend.tool.probe_hint' => 'Run after installation to check each command',
    'frontend.tool.remove_command' => 'Remove :name',
    'frontend.tool.runs' => 'runs',
    'frontend.tool.step' => 'Installer',
    'frontend.tool.step_hint' => 'Install programs from the journal or an imported archive',
    'frontend.tool.step_placeholder' => 'Select installer',
    'frontend.tool.title' => 'New tool',

    // ----------[ Groups ]----------

    'groups.build' => 'Build',
    'groups.cloud' => 'Cloud',
    'groups.containers' => 'Containers',
    'groups.custom' => 'Custom',
    'groups.databases' => 'Databases',
    'groups.languages' => 'Languages',

    // ----------[ Health ]----------

    'health.needs_build' => 'Rebuild required',

    // ----------[ Image States ]----------

    'image_states.building' => 'Building',
    'image_states.failed' => 'Failed',
    'image_states.not_built' => 'Not built',
    'image_states.ready' => 'Ready',

    // ----------[ Images ]----------

    'images.bare' => 'No toolkits',

    // ----------[ Images Page ]----------

    'images_page.added' => '+ :name',
    'images_page.allowed_by' => 'Allowed by :name',
    'images_page.built' => 'Built :when',
    'images_page.delete_question' => 'Delete :name?',
    'images_page.deleted' => 'Image deleted',
    'images_page.empty_text' => 'An image is a set of toolkits for agents.',
    'images_page.empty_title' => 'No images yet',
    'images_page.from_archive' => 'From a release archive',
    'images_page.from_journal' => 'Built-in',
    'images_page.in_base' => 'In every image',
    'images_page.line' => '{0} :state · No toolkits|{1} :state · 1 toolkit|[2,*] :state · :count toolkits',
    'images_page.new' => 'New image',
    'images_page.new_name' => 'New image',
    'images_page.not_built' => 'Not built',
    'images_page.removed' => '− :name',
    'images_page.tab_line' => 'Toolkit images for profiles',
    'images_page.way_line' => 'Combine toolkits for a profile',

    // ----------[ Landing ]----------

    'landing.tab_line' => 'Commands for an image',
    'landing.way_line' => 'Group tools in a toolkit',

    // ----------[ List ]----------

    'list.base_line' => 'In every image · :commands',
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
    'mcp.tools.images_add_tool.description' => 'Proposes a tool no toolkit has for an image, installed by your Dockerfile lines. A user approves it. Then build the image.',
    'mcp.tools.images_add_tool.proposed' => 'Proposed. It is in no image until a user approves it. Go on with other work; you hear the answer.',
    'mcp.tools.images_add_tool.reason' => 'Why you need it, in one sentence. The user reads it.',
    'mcp.tools.images_add_tool.image' => 'The id of the image, as toolkit_images_index gives it.',
    'mcp.tools.images_add_tool.lines' => 'The Dockerfile lines that install it as root, such as RUN apt-get update && apt-get install -y rsync.',
    'mcp.tools.images_add_tool.name' => 'What a user calls it, such as rsync.',
    'mcp.tools.images_add_tool.toolkit' => 'The key of the custom toolkit it changes. Leave it out for a new tool.',
    'mcp.tools.images_build.description' => 'Builds an image as its toolkits are now, also when that failed before. The status in the answer is ready at once when the same toolkits were built already. Agents take the last good build at their next container start.',
    'mcp.tools.images_build.image' => 'The id of the image, as toolkit_images_index gives it.',
    'mcp.tools.images_build.waiting' => 'You can end your turn. The journal will tell you when the image build ends.',
    'mcp.tools.images_build.ready' => 'All builds for this image are ready.',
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

    // ----------[ Navigation ]----------

    'navigation.words' => 'images, programs',

    // ----------[ Programs ]----------

    'programs.failed' => 'Couldn’t install the programs.',

    // ----------[ Reader ]----------

    'reader.about_base' => 'In every image',
    'reader.about_local' => 'Custom',
    'reader.about_shipped' => 'Built-in · Updated with the journal',
    'reader.base' => 'the base image',
    'reader.check' => 'Check',
    'reader.details' => 'Details',
    'reader.dockerfile' => 'Dockerfile',
    'reader.downloads' => 'Downloads',
    'reader.folder' => 'Folder',
    'reader.gives' => 'Agent commands: :commands',
    'reader.images' => 'Used by',
    'reader.images_base' => 'Available to all agents',
    'reader.images_more' => '{1} :count more image|[2,*] :count more images',
    'reader.images_none' => 'Not used yet',
    'reader.in_kits' => 'Toolkits',
    'reader.includes' => 'Includes',
    'reader.installed_by' => 'Installed by',
    'reader.installs' => 'Installs',
    'reader.key' => 'Key',
    'reader.needs' => 'Requires',
    'reader.needs_nothing' => 'None',
    'reader.platforms' => 'Platforms',
    'reader.step_tools' => 'Installs',
    'reader.tools' => 'Tools',
    'reader.version' => 'version :number',
    'reader.versions' => 'Versions',

    // ----------[ Proposal ]----------

    'proposal.approve' => 'Approve',
    'proposal.approve_title' => 'Approve Dockerfile lines',
    'proposal.available' => 'Available to all images',
    'proposal.asked_by' => 'Asked by :agent',
    'proposal.change_label' => 'Changed tool',
    'proposal.changed' => 'Image changed · Can’t be approved',
    'proposal.check' => 'Check: :command',
    'proposal.decline' => 'Deny',
    'proposal.downloads' => 'Downloads are fetched again on every build',
    'proposal.signs' => 'Contains non-ASCII characters',
    'proposal.stored_reason' => 'Added before approval was needed',
    'proposal.images' => 'Images: :images',
    'proposal.label' => 'New tool',
    'proposal.status.approved' => 'Approved',
    'proposal.status.declined' => 'Denied',
    'proposal.status.replaced' => 'Replaced',
    'proposal.status.waiting' => 'Needs you',
    'proposal.title' => ':tool · :image',

    // ----------[ Refused ]----------

    'refused.agent_on_machine' => 'This agent works on your machine. Install the program there.',
    'refused.archived' => 'This toolkit was deleted. Copy it to create a new one.',
    'refused.argument' => 'A check argument of :pin is longer than 256 bytes or contains a control character.',
    'refused.build_failed' => 'The programs of :toolkits could not be installed. Build them again or turn off those toolkits.',
    'refused.build_interrupted' => 'The build of :toolkits was interrupted again. Build it again or turn off those toolkits.',
    'refused.build_pending' => 'The programs of this agent are being installed. The message is sent once they are ready.',
    'refused.image_preparing' => 'Preparing agent image. Your message is sent when it’s ready.',
    'refused.build_ready' => 'This build already succeeded. There is nothing to try again.',
    'refused.catalogue_collision' => 'This release has a built-in :key, and you already use that key. Copy yours with another key, then delete the original.',
    'refused.catalogue_damaged' => 'The built-in catalog is damaged at :key. Install the release again.',
    'refused.cycle' => 'Circular dependency: :path. Remove the last item.',
    'refused.definition_keys' => 'This definition has unknown or missing fields.',
    'refused.empty_image' => 'Add a toolkit before you build this image.',
    'refused.exports' => 'Rename all of the tool\'s programs, and nothing else.',
    'refused.image_in_use' => '{1} The profile :names uses this image. Choose another image there first.|[2,*] The profiles :names use this image. Choose another image there first.',
    'refused.image_not_built' => 'The image :name has no successful build yet. Build it, or choose another image.',
    'refused.in_use' => '{1} :names still uses this. Remove it there first.|[2,*] :count toolkits and tools still use this, such as :names. Remove it there first.',
    'refused.instruction' => 'Dockerfile lines can’t use :instruction. Remove it.',
    'refused.key_taken' => 'The key :key is already in use. Select another key.',
    'refused.in_use_by_agents' => 'Agents start on this image. You may only add built-in toolkits to it. Propose anything else with toolkit_images_add_tool, or make your own image.',
    'refused.needs_approval' => 'Needs approval from a user.',
    'refused.too_many_proposals' => ':limit proposals of yours still wait for your user. Wait for an answer first.',
    'refused.proposal_decided' => 'Already decided',
    'refused.proposal_changed' => 'The image changed since this was proposed. It can’t be approved.',
    'refused.may_not_change_agent' => 'The user who allowed this can’t change that agent.',
    'refused.missing' => ':path is not in the catalog. Select a version that exists.',
    'refused.lines_unapproved' => 'The Dockerfile lines of :tools need approval from a user. Approve them under Needs you.',
    'refused.mixed_versions' => ':key is selected in two versions, :first and :second. Select one.',
    'refused.not_allowed_by_user' => 'Needs approval from a user.',
    'refused.not_custom_tool' => 'Only custom tools made from Dockerfile lines can be edited here.',
    'refused.not_in_catalogue' => ':key is not a program of the built-in catalog.',
    'refused.not_relocatable' => 'This installer is built-in and cannot be copied. Copy the tool that uses it instead.',
    'refused.not_shipped' => 'Built-in toolkits can\'t be changed.',
    'refused.not_toolkit' => 'Only a toolkit\'s contents can be changed. Copy this to rename its programs.',
    'refused.platforms' => 'The selected installers have no platform in common.',
    'refused.preview_changed' => 'The catalog changed since you reviewed this. Review it again, then save.',
    'refused.program_missing' => ':step can’t provide :program as :name. Choose a program it installs, or keep the name of one the agent already has.',
    'refused.program_name' => ':name can’t be a program name. Use lowercase letters, digits, dots, dashes or plus signs.',
    'refused.program_taken' => ':owner already provides the program :name. Select another name.',
    'refused.program_twice' => 'The program :name comes from both :first and :second. Remove one of them.',
    'refused.release_file_digest' => 'The file :member doesn\'t match the reviewed installer. Install the release again.',
    'refused.shipped' => 'This is built-in. Copy it to change it.',
    'refused.stale' => 'This changed since you opened it. Review it, then save.',
    'refused.too_large' => ':path is too large · 32 levels, 1,000 items or 4,000 connections at most',
    'refused.wrong_type' => ':path can\'t be used here.',

    // ----------[ Resource ]----------

    'resource.created_notice' => ':name created',
    'resource.image_created' => ':name created',

    // ----------[ Running Work ]----------

    'running_work' => 'Building image with :toolkits',

    // ----------[ States ]----------

    'states.building' => 'Building',
    'states.failed' => 'Failed',
    'states.interrupted' => 'Interrupted',
    'states.partial' => 'Partially ready',
    'states.queued' => 'Queued',
    'states.ready' => 'Ready',

    // ----------[ Test States ]----------

    'test_states.failed' => 'Test failed',
    'test_states.passed' => 'Test passed',
    'test_states.running' => 'Testing build…',

    // ----------[ Title ]----------

    'title' => 'Toolkits',

    // ----------[ Tool Editor ]----------

    'tool_editor.from_archive' => 'Imported',
    'tool_editor.from_journal' => 'Built-in',

    // ----------[ Tools ]----------

    'tools.empty_notice.text' => 'Create a tool or import an archive',
    'tools.empty_notice.title' => 'No tools yet',
    'tools.tab_line' => 'A command and its installer',
    'tools.way_line' => 'Add an agent command',

    // ----------[ Types ]----------

    'types.step' => 'Installer',
    'types.tool' => 'Tool',
    'types.toolkit' => 'Toolkit',

    // ----------[ Usage ]----------

    'usage.images' => '{0} Not used|{1} 1 image|[2,*] :count images',
    'usage.toolkits' => '{0} Not used|{1} 1 toolkit|[2,*] :count toolkits',

    // ----------[ Views ]----------

    'views.images' => 'Images',
    'views.toolkits' => 'Toolkits',
    'views.tools' => 'Tools',

    // ----------[ New Agent Image ]----------

    'new_agent_image.empty' => 'Profile default',
    'new_agent_image.label' => 'Image',

    // ----------[ Tool Review ]----------

    'tool_review.choose_step' => 'Select an installer',
    'tool_review.command_needed' => 'At least one command required',
    'tool_review.fix' => 'Fix marked fields',
    'tool_review.gives' => 'Commands: :commands',
    'tool_review.in_base' => ':name is in the base image · Select another command',
    'tool_review.name_needed' => 'Tool name required',
    'tool_review.name_taken' => ':name already exists · Select another name',
    'tool_review.twice' => 'Duplicate command :name · Select another command',

    // ----------[ Search ]----------

    'search.toolkit' => 'Toolkit',
];
