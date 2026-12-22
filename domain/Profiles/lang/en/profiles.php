<?php

declare(strict_types=1);

return [
    // ----------[ Actions ]----------

    'actions.deleted' => 'Profile deleted',
    'actions.duplicate' => 'Duplicate',
    'actions.duplicated' => 'Profile duplicated',
    'actions.label' => 'New profile',
    'actions.show_agents' => 'Show agents',

    // ----------[ Attributes ]----------

    'attributes.distinct_names.validate' => 'Two checks are both named ":name". Give each a unique name.',
    'attributes.project_folders.validate' => 'Enter folders relative to the project root, such as docs, not ":folder".',
    'attributes.unchained_line.validate' => 'A check must be a single command. Add one check per command.',

    // ----------[ Controllers ]----------

    'controllers.create.invoke.back_with_notice' => 'Profile created',

    // ----------[ Domain ]----------

    'domain.description' => 'Decide what an agent may use and change, and which checks must pass before it stops.',
    'domain.title' => 'Profiles',

    // ----------[ Duplicate ]----------

    'duplicate.name' => 'Copy of :name',

    // ----------[ Empty Notice ]----------

    'empty_notice.text' => 'Agent models, roles and permissions',
    'empty_notice.title' => 'No profiles yet',

    // ----------[ Everything ]----------

    'everything' => 'All',

    // ----------[ Filters ]----------

    'filters.list.label.all' => 'All',
    'filters.list.label.main_agent' => 'Main agent',

    // ----------[ Form ]----------

    'form.access_fields.label.folders_it_may' => 'Editable folders',
    'form.access_fields.label.journal_tools' => 'Journal tools',
    'form.access_fields.label.tools' => 'Tools',
    'form.every_folder' => "All folders. Or enter one per line, such as\ndocs",
    'form.every_journal_tool' => 'None selected · All tools allowed',
    'form.every_tool' => 'None selected · All tools allowed',
    'form.folders_hint' => 'Shell can write anywhere · Remove the shell tool to enforce folder limits',
    'form.for_new.submit' => 'Create profile',
    'form.for_new.title' => 'New profile',
    'form.journal_dispatch' => 'Journal subagents',
    'form.journal_dispatch_hint' => 'Agents can start journal subagents on any offered profile · Readers can start writers',
    'form.journal_tools_hint' => 'Reading and answering messages is always allowed',
    'form.native_dispatch' => 'Native subagents',
    'form.native_dispatch_hint' => 'Driver subagents share files · Journal subagents must be on',
    'form.no_requirements' => 'None · Agent stops when done',
    'form.requirements_field.add_label' => 'Add a check',
    'form.requirements_field.label.checks_before_it' => 'Checks before stopping',
    'form.requirements_field.label.command' => 'Command',
    'form.requirements_field.label.name' => 'Name',
    'form.requirements_field.placeholder.composer_test' => 'composer test',
    'form.requirements_field.placeholder.tests' => 'Tests',
    'form.requirements_hint' => 'After file changes, agents stop once all checks pass',
    'form.start_fields.label.brief' => 'Brief',
    'form.start_fields.label.name' => 'Name',
    'form.start_fields.placeholder.how_an_agent' => 'Agent instructions',
    'form.start_fields.placeholder.reviewer' => 'Reviewer',

    // ----------[ From Profile ]----------

    'from_profile.with_meta' => 'Profile :number',

    // ----------[ Frontend ]----------

    'frontend.profile_reader.kind' => 'Profile',
    'frontend.profile_save.saving' => 'Saving',
    'frontend.profile_save.saved' => 'Saved',
    'frontend.profile_top.name' => 'Name',
    'frontend.profile_top.brief' => 'Brief',
    'frontend.profile_access.title' => 'Access',
    'frontend.profile_access.tools' => 'Tools',
    'frontend.profile_access.journal_tools' => 'Journal tools',
    'frontend.profile_access.folders' => 'Folders',
    'frontend.profile_access.grants' => 'Grants',
    'frontend.profile_access.all_tools' => 'All tools',
    'frontend.profile_access.all_journal_tools' => 'All journal tools',
    'frontend.profile_access.all_folders' => 'All folders',
    'frontend.profile_access.add_tool' => 'Add tool',
    'frontend.profile_access.add_folder' => 'Add folder',
    'frontend.profile_access.add_grant' => 'Add grant',
    'frontend.profile_access.folder' => 'Folder',
    'frontend.profile_access.folder_placeholder' => 'docs',
    'frontend.profile_names.all' => 'All',
    'frontend.profile_names.remove' => 'Remove :name',
    'frontend.profile_names.search' => 'Search',
    'frontend.profile_names.none' => 'None',
    'frontend.profile_entry.add' => 'Add',
    'frontend.profile_entry.cancel' => 'Cancel',
    'frontend.profile_checks.title' => 'Checks',
    'frontend.profile_checks.name' => 'Name',
    'frontend.profile_checks.command' => 'Command',
    'frontend.profile_checks.add' => 'Add check',
    'frontend.profile_agent.title' => 'Agent',
    'frontend.profile_agent.driver' => 'Driver',
    'frontend.profile_agent.model' => 'Model',
    'frontend.profile_agent.effort' => 'Effort',
    'frontend.profile_image.images' => 'Images',
    'frontend.profile_image.pick' => 'Image',
    'frontend.profile_image.title' => 'Image',
    'frontend.profile_subagents.title' => 'Subagents',
    'frontend.profile_subagents.journal' => 'Journal subagents',
    'frontend.profile_subagents.native' => 'Native subagents',
    'frontend.profile_subagents.needs_journal' => 'Needs journal',
    'frontend.profile_danger.title' => 'Danger zone',
    'frontend.profile_danger.delete_profile' => 'Delete profile',
    'frontend.profile_danger.delete' => 'Delete',
    'frontend.profile_danger.question' => 'Delete :name?',
    'frontend.profile_danger.cancel' => 'Cancel',
    'frontend.profile_danger.deleted' => 'Profile deleted',
    'frontend.profile_danger.undo' => 'Undo',

    // ----------[ Image ]----------

    'image.bare' => 'Agent image only',
    'image.label' => 'Image',

    // ----------[ Instructions ]----------

    'instructions.placeholders.profile_name' => 'The name of the agent\'s profile',

    // ----------[ Landing ]----------

    'landing.way_line' => 'Choose agent permissions',

    // ----------[ Listeners ]----------

    'listeners.shipped_creator.main_agent_brief' => "You are the coordinator, the main agent the user talks to. Help the user from start to finish through the\njournal: read their messages and answer them first, keep the work in tasks and plans, and record what you\nlearn. When your profile lets you start subagents, hand off work that can go with agents_dispatch, give each a\nclear job, and check what they bring back before you report to the user.",
    'listeners.shipped_creator.shipped.brief.find_out_what' => 'Find out what you are asked, in the code, the journal or on the web, and report what you found with its evidence.',
    'listeners.shipped_creator.shipped.brief.review_the_change' => 'Review the change you are given and report what is wrong, with the file and the line.',

    // ----------[ Mcp ]----------

    'mcp.schema.access.description' => 'What an agent of the profile may use.',
    'mcp.schema.access.folders.description' => 'The folders whose files it may change, from the root of the project; empty for all.',
    'mcp.schema.access.journal_dispatch.description' => 'Whether agents on the profile may start a journal subagent with agents_dispatch. Off when left out.',
    'mcp.schema.access.journal_tools.description' => 'Names of the journal\'s tools it may use, such as scripts_update; empty for every one.',
    'mcp.schema.access.native_dispatch.description' => 'Whether agents on the profile may start a subagent of their own driver; it needs canDispatchSubagents too. Off when left out.',
    'mcp.schema.access.tools.description' => 'What the driver\'s own tools may do; empty for everything.',
    'mcp.schema.requirements.command.description' => 'One command, without && or a pipe.',
    'mcp.schema.requirements.description' => 'The commands that must pass before an agent that changed files stops.',
    'mcp.schema.requirements.name.description' => 'What it checks in a word or two, such as Tests.',
    'mcp.schema.start.driver.description' => 'The driver the agent runs on.',
    'mcp.schema.start.effort_text' => 'How hard the agent thinks. :value.',
    'mcp.schema.start.model_text' => 'The model the agent runs on. :value.',
    'mcp.tools.add_agent.actor.description' => 'The actor id of the agent.',
    'mcp.tools.add_agent.description' => 'Makes an agent work by a profile, in place of the one it had.',
    'mcp.tools.add_agent.profile.description' => 'The id of the profile.',
    'mcp.tools.create.brief.description' => 'The text the agent starts from.',
    'mcp.tools.create.description' => 'Creates a profile with the next profile number.',
    'mcp.tools.create.name.description' => 'What the profile is for, in a few words.',
    'mcp.tools.delete.description' => 'Deletes a profile.',
    'mcp.tools.delete.profile.description' => 'The id of the profile.',
    'mcp.tools.index.description' => 'Lists the profiles a page at a time, newest first, with their id, number, name and brief.',
    'mcp.tools.update.brief.description' => 'The text the agent starts from.',
    'mcp.tools.update.description' => 'Changes a profile; what is left out stays.',
    'mcp.tools.update.name.description' => 'What the profile is for, in a few words.',
    'mcp.tools.update.profile.description' => 'The id of the profile.',

    // ----------[ Navigation ]----------

    'navigation.label' => 'Profiles',

    // ----------[ No Requirements ]----------

    'no_requirements' => 'None',

    // ----------[ Notices ]----------

    'notices.failed_requirements.agent_name' => 'An agent',
    'notices.failed_requirements.text' => 'Profile: :profile · Failed checks: :requirements',
    'notices.failed_requirements.title' => ':agent_name stopped before checks passed',

    // ----------[ Panel Of ]----------

    'panel_of.label' => 'Profile panels',

    // ----------[ Preview ]----------

    'preview.template' => 'No agent uses this profile · Agent and project details omitted',

    // ----------[ Reader ]----------

    'reader.off' => 'Off',
    'reader.on' => 'On',

    // ----------[ Reader Driver ]----------

    'reader_driver' => 'Driver',

    // ----------[ Reader Effort ]----------

    'reader_effort' => 'Effort',

    // ----------[ Reader Folders ]----------

    'reader_folders' => 'Editable folders',

    // ----------[ Reader Journal Tools ]----------

    'reader_journal_tools' => 'Journal tools',

    // ----------[ Reader Model ]----------

    'reader_model' => 'Model',

    // ----------[ Reader Requirements ]----------

    'reader_requirements' => 'Checks before stopping',

    // ----------[ Reader Tools ]----------

    'reader_tools' => 'Tools',

    // ----------[ Refused ]----------

    'refused.added_to_hidden' => 'There is no such profile. Choose one from the list.',
    'refused.agent_of_hidden' => 'This agent\'s profile cannot be changed.',
    'refused.hidden' => 'There is no such profile.',
    'refused.shipped' => ':name comes with the journal and cannot be changed or deleted. Duplicate it to make your own.',
    'refused.journal_required' => 'Native subagents need Journal subagents on as well.',

    // ----------[ Resource ]----------

    'resource.action_notice' => 'Profile :number saved',

    // ----------[ Start Field ]----------

    'start_field.fields.label.driver' => 'Driver',
    'start_field.fields.label.effort' => 'Effort',
    'start_field.fields.label.model' => 'Model',

    // ----------[ Title ]----------

    'title' => 'Profiles',

    // ----------[ Profile Page ]----------

    'profile_page.agents' => '{0} No agents|{1} 1 agent|[2,*] :count agents',
];
