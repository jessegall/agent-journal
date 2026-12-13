<?php

declare(strict_types=1);

return [
    // ----------[ Access ]----------

    'access.refusal_of_files' => 'Your profile lets you change files in :folders only, not :file.',
    'access.refusal_of_journal_tool' => 'Your profile does not allow the journal tool :name. It allows :allowed.',
    'access.refusal_of_tool' => 'Your profile does not allow :label. It allows :allowed.',

    // ----------[ Actions ]----------

    'actions.delete_question' => 'Delete this profile?',
    'actions.deleted' => 'Profile deleted.',
    'actions.label' => 'New profile',

    // ----------[ Attributes ]----------

    'attributes.distinct_names.validate' => 'Two checks are called ":name". Give each its own name.',
    'attributes.project_folders.validate' => 'A folder of a profile is named from the root of the project, such as docs, not ":folder".',
    'attributes.unchained_line.validate' => 'A check is one command, and ":value" is not. Make a check of each command.',

    // ----------[ Controllers ]----------

    'controllers.create.invoke.back_with_notice' => 'Profile created.',
    'controllers.update.done' => 'Profile saved.',

    // ----------[ Empty Notice ]----------

    'empty_notice.text' => 'A profile is a role for your agents: the model they run on, how they work and what they may do.',
    'empty_notice.title' => 'No profiles yet',

    // ----------[ Everything ]----------

    'everything' => 'All',

    // ----------[ Form ]----------

    'form.access_fields.label.folders_it_may' => 'Folders it may change',
    'form.access_fields.label.journal_tools' => 'Journal tools',
    'form.access_fields.label.tools' => 'Tools',
    'form.edit_label' => 'Edit',
    'form.every_folder' => "Every folder. Or one on each line, such as\ndocs",
    'form.every_journal_tool' => 'None chosen: it may use every tool of the journal.',
    'form.every_tool' => 'None chosen: it may use every tool.',
    'form.folders_hint' => 'A command in the shell can still write anywhere. Leave out the shell when folders matter.',
    'form.for_edit.title' => 'Edit profile :number',
    'form.for_new.submit' => 'Create profile',
    'form.for_new.title' => 'New profile',
    'form.journal_tools_hint' => 'Reading and answering messages is always allowed.',
    'form.no_requirements' => 'None: it stops when it is done.',
    'form.requirements_field.add_label' => 'Add a check',
    'form.requirements_field.label.checks_before_it' => 'Checks before it stops',
    'form.requirements_field.label.command' => 'Command',
    'form.requirements_field.label.name' => 'Name',
    'form.requirements_field.placeholder.composer_test' => 'composer test',
    'form.requirements_field.placeholder.tests' => 'Tests',
    'form.requirements_hint' => 'An agent that changed files runs each of these itself and stops once they passed.',
    'form.start_fields.label.brief' => 'Brief',
    'form.start_fields.label.name' => 'Name',
    'form.start_fields.placeholder.how_an_agent' => 'How an agent of this profile works',
    'form.start_fields.placeholder.reviewer' => 'Reviewer',
    'form.switches.label' => 'Pieces of the journal\'s text its agents do without',
    'form.switches.placeholder' => 'They read every piece',

    // ----------[ From Profile ]----------

    'from_profile.with_meta' => 'Profile :number',

    // ----------[ Listeners ]----------

    'listeners.shipped_creator.main_agent_brief' => "You are the coordinator, the main agent the user talks to. Help the user from start to finish through the\njournal: read their messages and answer them first, keep the work in tasks and plans, and record what you\nlearn. Start subagents for work that can be handed off, give each a clear job, and check what they bring back\nbefore you report to the user.",
    'listeners.shipped_creator.shipped.brief.find_out_what' => 'Find out what you are asked, in the code, the journal or on the web, and report what you found with its evidence.',
    'listeners.shipped_creator.shipped.brief.review_the_change' => 'Review the change you are given and report what is wrong, with the file and the line.',

    // ----------[ Mcp ]----------

    'mcp.schema.access.description' => 'What an agent of the profile may use.',
    'mcp.schema.access.folders.description' => 'The folders whose files it may change, from the root of the project; empty for all.',
    'mcp.schema.access.journal_tools.description' => 'Names of the journal\'s tools it may use, such as scripts_update; empty for every one.',
    'mcp.schema.access.tools.description' => 'What the program\'s own tools may do; empty for everything.',
    'mcp.schema.requirements.command.description' => 'One command, without && or a pipe.',
    'mcp.schema.requirements.description' => 'The commands that must pass before an agent that changed files stops.',
    'mcp.schema.requirements.name.description' => 'What it checks in a word or two, such as Tests.',
    'mcp.schema.start.effort_text' => 'How hard the agent thinks. :value.',
    'mcp.schema.start.model_text' => 'The model the agent runs on. :value.',
    'mcp.schema.start.program.description' => 'The program the agent runs on.',
    'mcp.tools.add_agent.actor.description' => 'The actor id of the agent.',
    'mcp.tools.add_agent.description' => 'Makes an agent work by a profile, in place of the one it had.',
    'mcp.tools.add_agent.profile.description' => 'The id of the profile.',
    'mcp.tools.create.brief.description' => 'The text the agent starts from.',
    'mcp.tools.create.description' => 'Creates a profile with the next profile number.',
    'mcp.tools.create.name.description' => 'What the profile is for, in a few words.',
    'mcp.tools.delete.description' => 'Deletes a profile.',
    'mcp.tools.delete.profile.description' => 'The id of the profile.',
    'mcp.tools.update.brief.description' => 'The text the agent starts from.',
    'mcp.tools.update.description' => 'Changes a profile; what is left out stays.',
    'mcp.tools.update.name.description' => 'What the profile is for, in a few words.',
    'mcp.tools.update.profile.description' => 'The id of the profile.',

    // ----------[ Navigation ]----------

    'navigation.label' => 'Profiles',

    // ----------[ No Requirements ]----------

    'no_requirements' => 'None',

    // ----------[ Notices ]----------

    'notices.failed_requirements.text' => 'It works by the profile :profile. Not passed: :requirements.',
    'notices.failed_requirements.title' => ':agent_name stopped before its checks passed',

    // ----------[ Reader Effort ]----------

    'reader_effort' => 'Effort',

    // ----------[ Reader Folders ]----------

    'reader_folders' => 'Folders it may change',

    // ----------[ Reader Journal Tools ]----------

    'reader_journal_tools' => 'Journal tools',

    // ----------[ Reader Model ]----------

    'reader_model' => 'Model',

    // ----------[ Reader Program ]----------

    'reader_program' => 'Program',

    // ----------[ Reader Requirements ]----------

    'reader_requirements' => 'Checks before it stops',

    // ----------[ Reader Tools ]----------

    'reader_tools' => 'Tools',

    // ----------[ Refused ]----------

    'refused.hidden' => 'There is no such profile.',
    'refused.program_unknown' => 'The journal runs no program named ":program".',

    // ----------[ Resource ]----------

    'resource.action_notice' => 'Profile :number saved.',

    // ----------[ Start Field ]----------

    'start_field.fields.label.effort' => 'Effort',
    'start_field.fields.label.model' => 'Model',
    'start_field.fields.label.program' => 'Program',

    // ----------[ States ]----------

    'states.root.notice_for.agent_name' => 'An agent',
    'states.root.requirements_notice' => 'Your profile asks for these before you stop. Run each exactly as it stands here, and fix what fails:',

    // ----------[ Title ]----------

    'title' => 'Profiles',

    // ----------[ Instructions ]----------

    'instructions.placeholders.profile_name' => 'The name of the agent\'s profile',
];
