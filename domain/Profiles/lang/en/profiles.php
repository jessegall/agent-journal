<?php

declare(strict_types=1);

return [
    // ----------[ Domain ]----------

    'domain.description' => 'Decide what an agent may use and change, and which checks must pass before it stops.',
    'domain.title' => 'Profiles',

    // ----------[ Access ]----------

    'access.refusal_of_files' => 'Your profile lets you change files in :folders only, not :file.',
    'access.refusal_of_journal_tool' => 'Your profile does not allow the journal tool :name. It allows :allowed.',
    'access.dispatch_off' => 'Your profile does not let you start subagents. Do the work yourself, or ask the user to turn on Journal subagents in your profile.',
    'access.native_off' => 'This profile does not let its agents start subagents of their own program. Start one with agents_dispatch, or turn on Native subagents in the profile.',
    'access.refusal_of_tool' => 'Your profile does not allow :label. It allows :allowed.',

    // ----------[ Actions ]----------

    'actions.delete_question' => 'Delete this profile?',
    'actions.deleted' => 'Profile deleted.',
    'actions.duplicate' => 'Duplicate',
    'actions.duplicated' => 'Profile duplicated.',
    'actions.label' => 'New profile',
    'actions.show_agents' => 'Show agents',

    // ----------[ Attributes ]----------

    'attributes.distinct_names.validate' => 'Two checks are both named ":name". Give each a unique name.',
    'attributes.project_folders.validate' => 'Enter folders relative to the project root, such as docs, not ":folder".',
    'attributes.unchained_line.validate' => 'A check must be a single command. Add one check per command.',

    // ----------[ Controllers ]----------

    'controllers.create.invoke.back_with_notice' => 'Profile created.',
    'controllers.update.done' => 'Profile saved.',

    // ----------[ Duplicate ]----------

    'duplicate.name' => 'Copy of :name',

    // ----------[ Empty Notice ]----------

    'empty_notice.text' => 'A profile is a role for your agents: the model they run on, how they work and what they may do.',
    'empty_notice.title' => 'No profiles yet',

    // ----------[ Everything ]----------

    'everything' => 'All',

    // ----------[ Form ]----------

    'form.access_fields.label.folders_it_may' => 'Editable folders',
    'form.access_fields.label.journal_tools' => 'Journal tools',
    'form.access_fields.label.tools' => 'Tools',
    'form.edit_label' => 'Edit',
    'form.every_folder' => "All folders. Or enter one per line, such as\ndocs",
    'form.every_journal_tool' => 'None selected. All tools are allowed.',
    'form.every_tool' => 'None selected. All tools are allowed.',
    'form.folders_hint' => 'Shell commands can still write anywhere. Remove the shell tool to enforce folder limits.',
    'form.journal_dispatch' => 'Journal subagents',
    'form.journal_dispatch_hint' => 'Agents may start a subagent of the journal, on any profile offered. Even a reader can start a writer.',
    'form.native_dispatch' => 'Native subagents',
    'form.native_dispatch_hint' => 'Agents may start a subagent of their own program. It shares their files and needs Journal subagents on.',
    'form.for_edit.submit' => 'Save',
    'form.for_edit.title' => 'Edit profile :number',
    'form.for_new.submit' => 'Create profile',
    'form.for_new.title' => 'New profile',
    'form.journal_tools_hint' => 'Reading and answering messages is always allowed.',
    'form.no_requirements' => 'None. The agent stops when it is done.',
    'form.requirements_field.add_label' => 'Add a check',
    'form.requirements_field.label.checks_before_it' => 'Checks before stopping',
    'form.requirements_field.label.command' => 'Command',
    'form.requirements_field.label.name' => 'Name',
    'form.requirements_field.placeholder.composer_test' => 'composer test',
    'form.requirements_field.placeholder.tests' => 'Tests',
    'form.requirements_hint' => 'After changing files, the agent runs each check and stops once all pass.',
    'form.start_fields.label.brief' => 'Brief',
    'form.start_fields.label.name' => 'Name',
    'form.start_fields.placeholder.how_an_agent' => 'Describe how agents with this profile work',
    'form.start_fields.placeholder.reviewer' => 'Reviewer',
    'form.switches.label' => 'Excluded instructions',
    'form.switches.placeholder' => 'None',

    // ----------[ Reader ]----------

    'reader.on' => 'On',
    'reader.off' => 'Off',

    // ----------[ From Profile ]----------

    'from_profile.with_meta' => 'Profile :number',

    // ----------[ Instructions ]----------

    'instructions.placeholders.profile_name' => 'The name of the agent\'s profile',

    // ----------[ Listeners ]----------

    'listeners.shipped_creator.main_agent_brief' => "You are the coordinator, the main agent the user talks to. Help the user from start to finish through the\njournal: read their messages and answer them first, keep the work in tasks and plans, and record what you\nlearn. When your profile lets you start subagents, hand off work that can go with agents_dispatch, give each a\nclear job, and check what they bring back before you report to the user.",
    'listeners.shipped_creator.shipped.brief.find_out_what' => 'Find out what you are asked, in the code, the journal or on the web, and report what you found with its evidence.',
    'listeners.shipped_creator.shipped.brief.review_the_change' => 'Review the change you are given and report what is wrong, with the file and the line.',

    // ----------[ Mcp ]----------

    'mcp.schema.access.description' => 'What an agent of the profile may use.',
    'mcp.schema.access.folders.description' => 'The folders whose files it may change, from the root of the project; empty for all.',
    'mcp.schema.access.journal_dispatch.description' => 'Whether agents on the profile may start a journal subagent with agents_dispatch. Off when left out.',
    'mcp.schema.access.native_dispatch.description' => 'Whether agents on the profile may start a subagent of their own program; it needs canDispatchSubagents too. Off when left out.',
    'mcp.schema.access.journal_tools.description' => 'Names of the journal\'s tools it may use, such as scripts_update; empty for every one.',
    'mcp.schema.access.tools.description' => 'What the driver\'s own tools may do; empty for everything.',
    'mcp.schema.requirements.command.description' => 'One command, without && or a pipe.',
    'mcp.schema.requirements.description' => 'The commands that must pass before an agent that changed files stops.',
    'mcp.schema.requirements.name.description' => 'What it checks in a word or two, such as Tests.',
    'mcp.schema.start.effort_text' => 'How hard the agent thinks. :value.',
    'mcp.schema.start.model_text' => 'The model the agent runs on. :value.',
    'mcp.schema.start.program.description' => 'The driver the agent runs on.',
    'mcp.tools.add_agent.actor.description' => 'The actor id of the agent.',
    'mcp.tools.add_agent.description' => 'Makes an agent work by a profile, in place of the one it had.',
    'mcp.tools.add_agent.profile.description' => 'The number of the profile.',
    'mcp.tools.create.brief.description' => 'The text the agent starts from.',
    'mcp.tools.create.description' => 'Creates a profile with the next profile number.',
    'mcp.tools.create.name.description' => 'What the profile is for, in a few words.',
    'mcp.tools.delete.description' => 'Deletes a profile.',
    'mcp.tools.delete.profile.description' => 'The number of the profile.',
    'mcp.tools.update.brief.description' => 'The text the agent starts from.',
    'mcp.tools.update.description' => 'Changes a profile; what is left out stays.',
    'mcp.tools.update.name.description' => 'What the profile is for, in a few words.',
    'mcp.tools.update.profile.description' => 'The number of the profile.',
    'mcp.tools.index.description' => 'Lists the profiles a page at a time, newest first, with their number, name and brief.',

    // ----------[ Navigation ]----------

    'navigation.label' => 'Profiles',

    // ----------[ No Requirements ]----------

    'no_requirements' => 'None',

    // ----------[ Notices ]----------

    'notices.failed_requirements.text' => 'Profile: :profile. Checks not passed: :requirements.',
    'notices.failed_requirements.title' => ':agent_name stopped before its checks passed',

    // ----------[ Panel Of ]----------

    'panel_of.label' => 'Profile panels',

    // ----------[ Preview ]----------

    'preview.template' => 'No agent uses this profile yet, so details about the agent and its project are left out.',

    // ----------[ Reader Effort ]----------

    'reader_effort' => 'Effort',

    // ----------[ Reader Folders ]----------

    'reader_folders' => 'Editable folders',

    // ----------[ Reader Journal Tools ]----------

    'reader_journal_tools' => 'Journal tools',

    // ----------[ Reader Model ]----------

    'reader_model' => 'Model',

    // ----------[ Reader Program ]----------

    'reader_program' => 'Driver',

    // ----------[ Reader Requirements ]----------

    'reader_requirements' => 'Checks before stopping',

    // ----------[ Reader Tools ]----------

    'reader_tools' => 'Tools',

    // ----------[ Refused ]----------

    'refused.added_to_hidden' => 'There is no such profile. Choose one from the list.',
    'refused.agent_of_hidden' => 'This agent\'s profile cannot be changed.',
    'refused.hidden' => 'There is no such profile.',
    'refused.no_toolkit_choice' => 'This profile has no saved choice :number. Pick one from its history.',
    'refused.no_toolkit_draft' => 'There is no draft to discard. Reload to see the profile as it is.',
    'refused.toolkit_preview_changed' => 'The catalogue changed since you reviewed this. Review it again, then save.',
    'refused.toolkits_stale' => 'These toolkits changed since you opened them. Look again, then save.',
    'refused.toolkits_unavailable' => 'This profile is not available. Choose another profile.',
    'refused.journal_required' => 'Native subagents need Journal subagents on as well.',

    // ----------[ Resource ]----------

    'resource.action_notice' => 'Profile :number saved.',

    // ----------[ Start Field ]----------

    'start_field.fields.label.effort' => 'Effort',
    'start_field.fields.label.model' => 'Model',
    'start_field.fields.label.program' => 'Driver',

    // ----------[ States ]----------

    'states.validate_changes.notice_for.agent_name' => 'An agent',
    'states.validate_changes.requirements_notice' => 'Your profile asks for these before you stop. Run each exactly as it stands here, and fix what fails:',

    // ----------[ Title ]----------

    'title' => 'Profiles',

    // ----------[ Landing ]----------

    'landing.way_line' => 'Choose what an agent may use and do.',

    // ----------[ Mark ]----------

    'mark.request' => 'Profile request',

    // ----------[ Filters ]----------

    'filters.list.label.all' => 'All',
    'filters.list.label.main_agent' => 'Main agent',
];
