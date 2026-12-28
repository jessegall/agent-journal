<?php

declare(strict_types=1);

return [
    // ----------[ Actions ]----------

    'actions.created' => 'Profile created',
    'actions.delete_question' => 'Delete :name?',
    'actions.deleted' => 'Profile deleted',
    'actions.duplicate' => 'Duplicate',
    'actions.duplicated' => 'Profile duplicated',
    'actions.label' => 'New profile',
    'actions.show_agents' => 'Show agents',

    // ----------[ Address Request ]----------

    'address_request.allow' => 'Allow',
    'address_request.deny' => 'Deny',
    'address_request.refused.decided' => 'Already decided',
    'address_request.refused.of_owner' => 'Only an owner of the journal or the user who made the profile decides this.',
    'address_request.status.allowed' => 'Allowed',
    'address_request.status.refused' => 'Denied',
    'address_request.status.waiting' => 'Waiting',

    // ----------[ Address Request Card ]----------

    'address_request_card.label' => 'Address · :profile',

    // ----------[ Attributes ]----------

    'attributes.distinct_names.validate' => 'Two checks are both named ":name". Give each a unique name.',
    'attributes.project_folders.validate' => 'Enter folders relative to the project root, such as docs, not ":folder".',
    'attributes.public_address.closed' => ':address is a private address. Agents reach addresses on the internet only.',
    'attributes.public_address.unknown' => 'Enter an IPv4 address, a range such as 203.0.113.0/24 or a full host name, not ":address".',
    'attributes.unchained_line.validate' => 'A check must be a single command. Add one check per command.',

    // ----------[ Domain ]----------

    'domain.description' => 'Decide what an agent may use and change, and which checks must pass before it stops.',
    'domain.title' => 'Profiles',

    // ----------[ Duplicate ]----------

    'duplicate.name' => 'Copy of :name',

    // ----------[ Empty Notice ]----------

    'empty_notice.text' => 'Agent models, roles and permissions',
    'empty_notice.title' => 'No profiles yet',

    // ----------[ Filters ]----------

    'filters.list.label.all' => 'All',
    'filters.list.label.main_agent' => 'Main agent',

    // ----------[ From Profile ]----------

    'from_profile.with_meta' => 'Profile :number',

    // ----------[ Frontend ]----------

    'frontend.new_profile.brief' => 'Brief',
    'frontend.new_profile.create' => 'Create',
    'frontend.new_profile.creating' => 'Creating',
    'frontend.new_profile.name' => 'Name',
    'frontend.new_profile.name_needed' => 'Name needed',
    'frontend.new_profile.placeholder' => 'Insert field',
    'frontend.new_profile.title' => 'New profile',
    'frontend.new_profile.unsaved' => 'Unsaved',
    'frontend.profile_access.add_folder' => 'Add folder',
    'frontend.profile_access.add_grant' => 'Add permission',
    'frontend.profile_access.add_tool' => 'Add tool',
    'frontend.profile_access.all_folders' => 'All folders',
    'frontend.profile_access.all_journal_tools' => 'All journal tools',
    'frontend.profile_access.all_tools' => 'All tools',
    'frontend.profile_access.folder' => 'Folder',
    'frontend.profile_access.folder_placeholder' => 'docs',
    'frontend.profile_access.folders' => 'Folders',
    'frontend.profile_access.journal_tools' => 'Journal tools',
    'frontend.profile_access.only_reads' => 'Only reads',
    'frontend.profile_access.shell_note' => 'Shell commands can reach every folder',
    'frontend.profile_access.title' => 'Access',
    'frontend.profile_access.tools' => 'Tools',
    'frontend.profile_addresses.add' => 'Add address',
    'frontend.profile_addresses.address' => 'Address',
    'frontend.profile_addresses.address_placeholder' => '203.0.113.7',
    'frontend.profile_addresses.can_open' => 'Open addresses without asking',
    'frontend.profile_addresses.none' => 'None added',
    'frontend.profile_addresses.port' => 'Port',
    'frontend.profile_addresses.port_placeholder' => '22',
    'frontend.profile_addresses.title' => 'Network access',
    'frontend.profile_addresses.waiting' => 'Waiting',
    'frontend.profile_agent.driver' => 'Driver',
    'frontend.profile_agent.effort' => 'Effort',
    'frontend.profile_agent.model' => 'Model',
    'frontend.profile_agent.title' => 'Agent defaults',
    'frontend.profile_checks.add' => 'Add check',
    'frontend.profile_checks.command' => 'Command',
    'frontend.profile_checks.name' => 'Name',
    'frontend.profile_checks.title' => 'Checks',
    'frontend.profile_danger.delete_profile' => 'Delete profile',
    'frontend.profile_danger.deleted' => 'Profile deleted',
    'frontend.profile_danger.question' => 'Delete :name?',
    'frontend.profile_danger.title' => 'Danger zone',
    'frontend.profile_danger.undo' => 'Undo',
    'frontend.profile_image.images' => 'Toolkits',
    'frontend.profile_image.next_start' => 'Applies at the agent\'s next start',
    'frontend.profile_image.pick' => 'Image',
    'frontend.profile_image.pick_image' => 'Pick image',
    'frontend.profile_image.title' => 'Default image',
    'frontend.profile_names.all' => 'All',
    'frontend.profile_names.none' => 'None',
    'frontend.profile_names.remove' => 'Remove :name',
    'frontend.profile_names.search' => 'Search',
    'frontend.profile_reader.type' => 'Profile',
    'frontend.profile_started_agents.journal' => 'Of the journal',
    'frontend.profile_started_agents.native' => 'Of Claude Code or Codex',
    'frontend.profile_started_agents.needs_journal' => 'Needs those of the journal',
    'frontend.profile_started_agents.title' => 'Subagents',
    'frontend.profile_top.brief' => 'Brief',
    'frontend.profile_top.name' => 'Name',

    // ----------[ Image ]----------

    'image.base' => 'Base image',
    'image.no_toolkits' => 'No toolkits',

    // ----------[ Instructions ]----------

    'instructions.address_permission.off' => 'You request an address: your profile does not have the permission Open addresses.',
    'instructions.address_permission.on' => 'You open an address yourself: your profile has the permission Open addresses.',
    'instructions.placeholders.address_permission' => 'Whether the agent opens addresses itself',
    'instructions.placeholders.profile_name' => 'The name of the agent\'s profile',

    // ----------[ Landing ]----------

    'landing.way_line' => 'Choose agent permissions',

    // ----------[ Listeners ]----------

    'listeners.shipped_creator.main_agent_brief' => 'You are the coordinator, the main agent the user talks to. Help the user from start to finish through the journal: read their messages and answer them first, keep the work in tasks and plans, and record what you learn. When your profile lets you start subagents, hand off work that can go with agents_dispatch, give each a clear job, and check what they bring back before you report to the user.',
    'listeners.shipped_creator.shipped.brief.find_out_what' => 'Find out what you are asked, in the code, the journal or on the web, and report what you found with its evidence.',
    'listeners.shipped_creator.shipped.brief.review_the_change' => 'Review the change you are given and report what is wrong, with the file and the line.',

    // ----------[ Mcp ]----------

    'mcp.schema.access.addresses.description' => 'The addresses its agents may reach besides the web, such as SSH on one server. Send all of them, with the new one added. On a profile with canOpenAddresses you open one at once; on any other a user gets your request and allows or denies it.',
    'mcp.schema.access.description' => 'What an agent of the profile may use; what you leave out stays, and is off or empty on a new profile. Whether its agents open addresses, only a user turns on. What a user chose of connected services stays: only a user changes that, on the page of the profile.',
    'mcp.schema.access.folders.description' => 'The folders whose files it may change, from the root of the project; empty for all.',
    'mcp.schema.access.journal_dispatch.description' => 'Whether agents on the profile may start a journal subagent with agents_dispatch.',
    'mcp.schema.access.journal_tools.description' => 'Names of the journal\'s tools it may use, such as scripts_update; empty for every one.',
    'mcp.schema.access.native_dispatch.description' => 'Whether agents on the profile may start a subagent of their own driver; it needs canStartAgents too.',
    'mcp.schema.access.only_reads.description' => 'Whether its agents only read: they work in the folder of the agent that starts them, without a copy, and change nothing there.',
    'mcp.schema.access.tools.description' => 'What the driver\'s own tools may do; empty for everything.',
    'mcp.schema.image.description' => 'The image for agents at their next container start, from toolkit_images_index. Blank uses the default.',
    'mcp.schema.reason.description' => 'Why you need a new address, in a sentence or two, which your user reads when they decide. Needed for an address you may not open yourself.',
    'mcp.schema.requirements.command.description' => 'One command, without && or a pipe.',
    'mcp.schema.requirements.description' => 'The commands that must pass before an agent that changed files stops.',
    'mcp.schema.requirements.name.description' => 'What it checks in a word or two, such as Tests.',
    'mcp.schema.start.driver.description' => 'The driver the agent runs on.',
    'mcp.schema.start.effort_text' => 'How hard the agent thinks. :value.',
    'mcp.schema.start.model_text' => 'The model the agent runs on. :value.',
    'mcp.tools.add_agent.actor.description' => 'The actor id of the agent.',
    'mcp.tools.add_agent.description' => 'Makes an agent without a profile work by this one. An agent keeps the profile it has: start a new chat for another.',
    'mcp.tools.add_agent.profile.description' => 'The id of the profile.',
    'mcp.tools.create.brief.description' => 'The text the agent starts from.',
    'mcp.tools.create.description' => 'Creates a profile with the next profile number.',
    'mcp.tools.create.name.description' => 'What the profile is for, in a few words.',
    'mcp.tools.delete.description' => 'Deletes a profile.',
    'mcp.tools.delete.profile.description' => 'The id of the profile.',
    'mcp.tools.index.description' => 'Lists the profiles a page at a time, newest first, with their id, number, name, brief and the addresses their agents may reach besides the web, those that wait for a user, and whether their agents open addresses themselves.',
    'mcp.tools.update.brief.description' => 'The text the agent starts from.',
    'mcp.tools.update.description' => 'Changes a profile; what is left out stays.',
    'mcp.tools.update.name.description' => 'What the profile is for, in a few words.',
    'mcp.tools.update.profile.description' => 'The id of the profile.',

    // ----------[ Menu Heading ]----------

    'menu_heading.addresses' => 'Addresses',
    'menu_heading.count' => ':label :count',
    'menu_heading.label' => 'Profile',
    'menu_heading.none' => 'None',

    // ----------[ Navigation ]----------

    'navigation.label' => 'Profiles',

    // ----------[ New Agent Profile ]----------

    'new_agent_profile.empty' => 'No profile',

    // ----------[ Notices ]----------

    'notices.failed_requirements.agent_name' => 'An agent',
    'notices.failed_requirements.text' => 'Profile: :profile · Failed checks: :requirements',
    'notices.failed_requirements.title' => ':agent_name stopped before checks passed',

    // ----------[ Panels ]----------

    'panels.label' => 'Profile panels',

    // ----------[ Preview ]----------

    'preview.template' => 'Not used yet · Example without agent or project',

    // ----------[ Profile Page ]----------

    'profile_page.agents' => '{0} No agents|{1} 1 agent|[2,*] :count agents',
    'profile_page.started_agents' => '{1} 1 subagent|[2,*] :count subagents',

    // ----------[ Refused ]----------

    'refused.added_to_hidden' => 'There is no such profile. Choose one from the list.',
    'refused.address_permission_of_user' => 'Only a user lets the agents of a profile open addresses. Your user turns it on in the journal: Profiles, :name, Access, Open addresses.',
    'refused.addresses_of_user' => 'Your list leaves out :addresses, which only a user closes. Your user does that in the journal: Profiles, :name, Access, May reach.',
    'refused.addresses_without_reason' => 'Send why you need :addresses in reason: your user reads it, and allows or denies the request.',
    'refused.agent_of_hidden' => 'This agent\'s profile cannot be changed.',
    'refused.chosen_once' => 'This agent works by :name and keeps that profile. Start a new chat for another one.',
    'refused.grants_of_user' => 'Only a user changes what the agents of a profile may use of other parts, such as secrets and services. Your user does that in the journal: Profiles, :name, Access.',
    'refused.hidden' => 'There is no such profile.',
    'refused.journal_required' => 'Subagents of Claude Code or Codex need subagents of the journal.',
    'refused.moved_by_agent' => 'A user gave :name addresses, secrets or integrations, so only a user puts a working agent on it.',
    'refused.shipped' => ':name is built-in and can\'t be changed. Duplicate it to make your own.',

    // ----------[ Resource ]----------

    'resource.action_notice' => 'Profile :number saved',

    // ----------[ Title ]----------

    'title' => 'Profiles',
];
