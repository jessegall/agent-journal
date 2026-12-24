<?php

declare(strict_types=1);

return [
    // ----------[ Actions ]----------

    'actions.approve' => 'Approve',
    'actions.delete_question' => 'Delete this script?',
    'actions.deleted' => 'Script deleted',
    'actions.label' => 'New script',
    'actions.run_tests' => 'Run tests',
    'actions.test' => 'Test',

    // ----------[ Agent Store Panel ]----------

    'agent_store_panel.clear_question' => 'Clear the stored values of :agent?',
    'agent_store_panel.deleted_script' => 'A deleted script',
    'agent_store_panel.empty_line' => 'No agent values yet',
    'agent_store_panel.title' => 'Stored values',

    // ----------[ Chain ]----------

    'chain.notice' => 'Scripts kept triggering each other (:limit deep), so they were stopped. Change one so they no longer trigger each other.',

    // ----------[ Chat Start ]----------

    'chat_start.placeholder' => 'Describe the script',
    'chat_start.purpose' => 'Describe the script · An agent writes and tests it · Runs only after saving',
    'chat_start.title' => 'Write a script',

    // ----------[ Comparisons ]----------

    'comparisons.at_least_comparison.help' => 'The number is this or greater.',
    'comparisons.at_most_comparison.help' => 'The number is this or less.',
    'comparisons.containment_comparison.help' => 'The text holds this, or the list does.',
    'comparisons.empty_value_predicate.help' => 'Empty: no value, empty text or empty list · 0 is a value',
    'comparisons.equality_comparison.help' => 'The value is this one.',
    'comparisons.filled_value_predicate.help' => 'There is something in it.',
    'comparisons.greater_than_comparison.help' => 'The number is greater than this.',
    'comparisons.inequality_comparison.help' => 'The value is not this one.',
    'comparisons.less_than_comparison.help' => 'The number is less than this.',
    'comparisons.membership_comparison.help' => 'The value is one of these, written as ("open", "started").',
    'comparisons.prefix_comparison.help' => 'The text begins with this.',
    'comparisons.suffix_comparison.help' => 'The text ends with this.',

    // ----------[ Controllers ]----------

    'controllers.clear_agent_store.done' => 'Store cleared',
    'controllers.clear_user_store.done' => 'Store cleared',
    'controllers.repeat_test_run.done' => 'Test run started',

    // ----------[ Data ]----------

    'data.script_compilation.scope_notice' => 'No agents selected · Add GLOBAL SCOPE Journal.Actors.Scope.Agent to run for every agent',

    // ----------[ Domain ]----------

    'domain.description' => 'Automate what happens when something changes, in short scripts the journal runs for you.',
    'domain.title' => 'Scripts',

    // ----------[ Dto ]----------

    'dto.actor_payload.id' => 'The id of the actor the handler runs for.',
    'dto.actor_payload.name' => 'The name it goes by.',
    'dto.actor_payload.type' => 'The scope of its type, such as Journal.Actors.Scope.Agent.',

    // ----------[ Empty Notice ]----------

    'empty_notice.text' => 'Scripts for agent behavior',
    'empty_notice.title' => 'No scripts yet',

    // ----------[ Enums ]----------

    'enums.script_type.list' => 'list',
    'enums.script_type.number' => 'number',
    'enums.script_type.text' => 'text',
    'enums.script_type.yes_no' => 'yes or no',

    // ----------[ Frontend ]----------

    'frontend.flow.no' => 'no',
    'frontend.flow.yes' => 'yes',
    'frontend.reader.checks_as_you_type' => 'Checks as you type',
    'frontend.reader.colours_of_the_editor' => 'Editor colours',
    'frontend.reader.compilation_panel.check' => 'Check',
    'frontend.reader.compilation_panel.no_problems_found' => 'No problems found',
    'frontend.reader.compilation_panel.what_runs_is_what' => 'Running saved version',
    'frontend.reader.compilation_panel.your_text_is_kept' => 'Select a problem to view its line',
    'frontend.reader.ctrl_space_completes' => 'Ctrl Space completes',
    'frontend.reader.editor' => 'Editor',
    'frontend.reader.empty.a_script_reacts_to' => 'React to agent activity · Start with ON and a moment, such as ON StopRequested AS hook · End with END',
    'frontend.reader.empty.no_script_yet' => 'No script yet',
    'frontend.reader.empty.start_from_an_example' => 'Start from an example',
    'frontend.reader.flow_panel.flow_of_the_script' => 'Flow',
    'frontend.reader.flow_panel.from_before_the_problem' => 'Last working version · Updates after fixes',
    'frontend.reader.flow_panel.show_beside_the_script' => 'Show side by side',
    'frontend.reader.flow_panel.show_large' => 'Show large',
    'frontend.reader.flow_panel.the_flow_shows_once_the_problems' => 'Fix problems to see the flow',
    'frontend.reader.flow_panel.the_flow_shows_once_the_script' => 'Add a handler to see the flow',
    'frontend.reader.format' => 'Format',
    'frontend.reader.line_was_just_changed' => 'Line :from changed',
    'frontend.reader.lines_to_were_just' => 'Lines :from–:to changed',
    'frontend.reader.ln_col' => 'Ln :line, Col :column',
    'frontend.reader.not_kept_here' => 'Not kept in this browser',
    'frontend.reader.not_saved_yet' => 'Not saved yet',
    'frontend.reader.one_problem' => '1 problem',
    'frontend.reader.problems.count' => ':count problems',
    'frontend.reader.problems.line' => 'Line :line',
    'frontend.reader.saved' => 'Saved',
    'frontend.reader.script' => 'Script',
    'frontend.reader.take_that_version' => 'Use that version',
    'frontend.reader.test_cases.expected' => 'Expected',
    'frontend.reader.test_cases.got' => 'Got',
    'frontend.reader.test_cases.line' => 'Line :line',
    'frontend.reader.test_cases.noted_not_run' => 'Not run: :commands',
    'frontend.reader.test_panel.no_test_run_yet' => 'No test runs yet · Ask an agent to test',
    'frontend.reader.test_panel.test_run' => 'Test run',
    'frontend.reader.this_script_was_changed' => 'Changed elsewhere',
    'frontend.reader.undo' => 'Undo',
    'frontend.versions_panel.version' => 'Version :number',

    // ----------[ Keywords ]----------

    'keywords.actor_store_keyword.help' => 'ACTOR STORE stops = 0 keeps a value for this script, one for each actor it runs for; AS gives it another name in the script.',
    'keywords.clear_keyword.help' => 'CLEAR ACTOR STORE stops makes a store start at its first value again; an actor store only for the actor the block runs for.',
    'keywords.deny_keyword.help' => 'DENY "text" refuses what the hook was about to let happen, with your words. Only in a hook handler.',
    'keywords.dispatch_keyword.help' => 'DISPATCH CreateMessage(inboxId: event.inboxId, body: "text") runs a command a domain lets scripts run, as the actor; one value needs no name: DISPATCH ReadMessage event.messageId.',
    'keywords.for_each_keyword.help' => 'FOR EACH file IN hook.files, END runs the statements below it once for each item of the list, under that name; at most 100 rounds.',
    'keywords.global_scope_keyword.help' => 'GLOBAL SCOPE Journal.Actors.Scope.Agent says whom every handler of the script runs for.',
    'keywords.global_store_keyword.help' => 'GLOBAL STORE reviews = 0 keeps one value for every script that names it; AS gives it another name in this script.',
    'keywords.if_keyword.help' => 'IF condition, ELSE, END runs the statements below it when the condition holds, and those after ELSE when it does not. They nest four deep.',
    'keywords.local_scope_keyword.help' => 'LOCAL SCOPE Journal.Actors.Scope.Agent, directly above an ON, says whom that handler runs for instead.',
    'keywords.local_store_keyword.help' => 'LOCAL STORE checked = 0 keeps a value for this script between its runs; AS gives it another name in the script.',
    'keywords.on_keyword.help' => 'ON trigger AS name, END runs the statements below it each time the trigger happens; name is what the block calls the trigger\'s values, such as ON MessageCreated AS message, then message.body.',
    'keywords.redirect_keyword.help' => 'REDIRECT Chat event.inboxId takes the page the user has open to that page, when they may see it.',
    'keywords.require_keyword.help' => 'REQUIRE condition goes on when it holds, and else ends the handler there, quietly.',
    'keywords.send_keyword.help' => 'SEND "text" gives the actor the text: an agent reads it in its work. {hook.command} in the text puts that value in.',
    'keywords.set_keyword.help' => 'SET stops = stops + 1 gives a store a new value, which the lines after it read.',
    'keywords.stop_keyword.help' => 'STOP ends the turn of the agent. Only in a hook handler.',
    'keywords.use_keyword.help' => 'USE Journal.Agents.Hooks makes the triggers of that group known by their last part.',
    'keywords.var_keyword.help' => 'VAR total = hook.count gives a name a value that never changes, until the end of the block it stands in.',

    // ----------[ Landing ]----------

    'landing.way_line' => 'Run a script on an event',

    // ----------[ Language ]----------

    'language.fix.add_it' => 'Add it',
    'language.fix.format' => 'Format',
    'language.fix.write_it' => 'Write it',
    'language.grammar.nodes.arithmetic.takes_numbers' => '+ and - work on numbers, not a :type.',
    'language.grammar.nodes.comparison.type' => ':words cannot be used with a :type here.',
    'language.grammar.parse_cursor.close.reason' => ':keyword has no END.',
    'language.grammar.parse_cursor.enter.refuse' => 'IF blocks can nest four levels deep at most.',
    'language.grammar.parse_cursor.expect_words.reason' => 'Expected :words.',
    'language.grammar.parse_cursor.next.refuse.a_text_has' => 'A text has no closing quote.',
    'language.grammar.parse_cursor.next.refuse.means_nothing_here' => 'Unexpected :text.',
    'language.grammar.parsers.condition.next_words' => 'Expected :next after :word.',
    'language.grammar.parsers.condition.parse.refuse' => 'Unexpected :cursor in the condition.',
    'language.grammar.parsers.condition.term.expect' => 'Expected ).',
    'language.grammar.parsers.handler.begins_with_on' => 'A handler begins with ON and a trigger.',
    'language.grammar.parsers.handler.names_its_value' => 'Name the values of :trigger with AS, such as ON :trigger AS hook.',
    'language.grammar.parsers.operand.following_word' => ':word can only follow :before.',
    'language.grammar.parsers.operand.list.close' => 'Expected ) after the values of a list.',
    'language.grammar.parsers.operand.literal.refuse' => ':token is not a value or a field.',
    'language.grammar.parsers.operand.parse.refuse' => 'Expected a value or a field.',
    'language.grammar.parsers.statement.parse.refuse' => 'Expected a statement.',
    'language.grammar.parsers.statement.top_level' => ':words goes at the top of a script, outside every handler.',
    'language.grammar.parsers.syntax_reader.takes_arguments' => 'Write each value by its name in parentheses, such as CreateMessage(inboxId: event.inboxId, body: "text").',
    'language.grammar.parsers.syntax_reader.takes_assigned_value' => 'Write = and a value here.',
    'language.grammar.parsers.syntax_reader.takes_choice' => 'Write one of :choices here.',
    'language.grammar.parsers.syntax_reader.takes_list' => 'Write IN and a list here.',
    'language.grammar.parsers.syntax_reader.takes_name' => 'Expected a name, such as the name of a command.',
    'language.grammar.parsers.syntax_reader.takes_named_value' => 'A value is written as name: value.',
    'language.grammar.parsers.syntax_reader.takes_new_name' => 'Write a name of one word here, without a dot.',
    'language.grammar.parsers.syntax_reader.takes_text' => 'Expected one quoted text.',
    'language.grammar.parsers.syntax_reader.takes_value' => 'Expected one value: a quoted text, a number or a field.',
    'language.grammar.parsers.syntax_reader.text_too_long' => 'Text can be at most 4096 characters.',
    'language.guide.commands' => 'Commands DISPATCH runs, each with the values it takes:',
    'language.guide.comparisons' => 'Comparisons; AND, OR, NOT and parentheses join them:',
    'language.guide.fixed_sets' => 'Values of fixed sets, written by their full name:',
    'language.guide.order' => "A script stands in this order: every USE together at the top, then at most one GLOBAL SCOPE, then the stores, then the blocks. A LOCAL SCOPE stands directly above its block. One blank line stands between two parts and between two blocks:\n\nUSE Journal.Agents.Hooks\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nON PromptSubmitted AS hook\n  IF hook.prompt IS \"deploy\"\n    SEND \"Read the rollout checklist first.\"\n  ELSE\n    SEND \"Say what you are about to change.\"\n  END\nEND\n\nUSE makes a group's names known by their last part; without it a name is written out in full. Without a scope a script runs for nobody. A text stands in double quotes, and a line that starts with # is a note.",
    'language.guide.pages' => 'Pages REDIRECT opens:',
    'language.guide.scopes' => 'Scopes:',
    'language.guide.statements' => 'Statements, one to a line:',
    'language.guide.triggers' => 'Triggers, each with the values a block reads:',
    'language.script_layout_validator.global_scope_place' => 'Put GLOBAL SCOPE below the USE lines and above the handlers.',
    'language.script_layout_validator.local_scope' => 'Put LOCAL SCOPE directly above its handler.',
    'language.script_layout_validator.no_blank_among_uses' => 'Remove blank lines between USE lines.',
    'language.script_layout_validator.one_blank_between_parts' => 'Separate parts and handlers with one blank line.',
    'language.script_layout_validator.uses_on_top' => 'Put all USE lines at the top.',
    'language.script_name_resolver.problem_with.add_use' => ':name is not known here. Add USE :group.',
    'language.script_name_resolver.problem_with.two_groups' => ':name exists in two groups you use. Write its full name.',
    'language.script_name_resolver.problem_with.unknown' => 'No trigger is named :name.',
    'language.script_name_resolver.problem_with.unknown_command' => 'No command is named :name.',
    'language.script_name_resolver.problem_with.unknown_page' => 'No page is named :name.',
    'language.script_name_resolver.problem_with.unknown_scope' => 'No scope is named :name.',
    'language.script_tester.test_agent' => 'Test agent',
    'language.syntax_error' => 'Line :script_line: :reason',
    'language.validator.actor_types' => ':words only works for :types, and this block can also run for :others. Put it in IF actor.type IS "Journal.Actors.Scope.:types".',
    'language.validator.clear_unknown_store' => 'The script has no :store :name to clear.',
    'language.validator.command.missing_value' => ':command needs the value :name. Write :form.',
    'language.validator.command.unknown_value' => ':command takes no value :name. Write :form.',
    'language.validator.command.wrong_type' => ':name takes a :type.',
    'language.validator.field.no_field' => ':value has no field :name.',
    'language.validator.field.refuse' => 'This handler reads its values as :values, not as :path.',
    'language.validator.field.unknown_value' => ':values has no value :name.',
    'language.validator.name_of_store' => ':name is a store of this script. Give the :words another name.',
    'language.validator.name_taken' => ':name is a name of a block this one stands in. Give the :words another name.',
    'language.validator.refuse_before_command' => ':words cannot stand here: nothing may change before the command is allowed.',
    'language.validator.refuse_under_event' => ':words works only in a hook handler. An event has already happened and cannot be refused.',
    'language.validator.second_global_scope' => 'A script has one GLOBAL SCOPE. Use LOCAL SCOPE in a handler for another one.',
    'language.validator.set_of_var' => ':name is a VAR and never changes. Use a STORE for a value that does.',
    'language.validator.store_name_taken' => 'There is a store called :name already, on line :line. Give this one another name here: :words :kept AS another_:kept.',
    'language.validator.store_twice' => 'This store is here already, on line :line, as :name. Use that name.',
    'language.validator.store_type' => 'The store :name keeps a :type.',
    'language.validator.trigger_outside_scope' => ':trigger never happens for the actors of :scope.',
    'language.validator.unknown_full_name' => 'Nothing is named :name. Write the full name of a scope or of a value of a fixed set.',
    'language.validator.unknown_store' => 'There is no store called :name. Add LOCAL STORE :name = 0 at the top.',
    'language.validator.unknown_use' => 'There is no group named :group.',

    // ----------[ Mcp ]----------

    'mcp.tools.create.description' => 'Saves a script, written in the script language, that runs on hooks and events. It runs for you at once, and for others only after your user approves it on its page: ask for that.',
    'mcp.tools.create.name.description' => 'A short name for the script.',
    'mcp.tools.create.source.description' => 'The script: ON a trigger, its statements, END. Read the language first with script_language_read.',
    'mcp.tools.create_test_run.actor_type.description' => 'The type of actor the case happens for, such as Agent or User.',
    'mcp.tools.create_test_run.cases.description' => 'The cases, 1 to 50, in their order.',
    'mcp.tools.create_test_run.description' => 'Tests a script\'s working copy on hooks you make up, each with what the script must do with it. Nothing the script does is carried out. The user sees the run beside the script.',
    'mcp.tools.create_test_run.expected.description' => 'What the script must do with it.',
    'mcp.tools.create_test_run.expected_text.description' => 'A text its line, refusal or command must hold.',
    'mcp.tools.create_test_run.script.description' => 'The id of the script.',
    'mcp.tools.create_test_run.situation.description' => 'The case in a few words, such as a stop with open tasks.',
    'mcp.tools.create_test_run.trigger.description' => 'The full name of the trigger the case starts, such as Journal.Agents.Hooks.StopRequested or Journal.Tasks.Events.TaskCreated.',
    'mcp.tools.create_test_run.values.description' => 'The values the trigger brings, by the names a script reads them with, such as closingWords for StopRequested. A value of the wrong type is refused.',
    'mcp.tools.delete.description' => 'Deletes a script.',
    'mcp.tools.delete.script.description' => 'The id of the script.',
    'mcp.tools.read.description' => 'Reads a script: the source that runs, its working copy and the problems in the working copy with their lines.',
    'mcp.tools.read.script.description' => 'The id of the script.',
    'mcp.tools.read_language.description' => 'Reads the script language in one page: the order of a script, and every trigger, statement and command with its values. Read it before you write a script.',
    'mcp.tools.read_language.done' => 'Read how scripts are written',
    'mcp.tools.update.description' => 'Changes a script; what is left out stays. A new source runs for others only after your user approves it on its page: ask for that.',
    'mcp.tools.update.name.description' => 'A short name for the script.',
    'mcp.tools.update.script.description' => 'The id of the script.',
    'mcp.tools.update.source.description' => 'The new text of the script: ON a trigger, its statements, END. It is saved as a new version the user can look at and turn back; a text with mistakes is refused with each one and its line.',

    // ----------[ Missing ]----------

    'missing.notice' => 'Your script :name no longer runs: the journal does not have :words.',

    // ----------[ Navigation ]----------

    'navigation.label' => 'Scripts',

    // ----------[ New Script ]----------

    'new_script.untitled' => 'Untitled script',

    // ----------[ Nodes ]----------

    'nodes.for_each_node.takes_list' => 'FOR EACH walks a list, not a :type.',
    'nodes.store_node.takes_value' => 'A store starts at a number, a text, or true or false.',

    // ----------[ Pages ]----------

    'pages.chat.label' => 'Chat',
    'pages.compilation.label' => 'Check',
    'pages.flow.label' => 'Flow',
    'pages.store.label' => 'Store',
    'pages.store.settings_label' => 'Stored values',
    'pages.test.label' => 'Test',
    'pages.versions.label' => 'Versions',

    // ----------[ Panel ]----------

    'panel.panel_of.label' => 'Beside the script',

    // ----------[ Profile Scripts ]----------

    'profile_scripts.label' => 'Scripts',
    'profile_scripts.panel.create_label' => 'New script',
    'profile_scripts.panel.empty_line' => 'No scripts yet',
    'profile_scripts.panel.name_label' => 'Name',
    'profile_scripts.panel.source_label' => 'Script',
    'profile_scripts.panel.title' => 'Scripts',

    // ----------[ Reader Meta ]----------

    'reader_meta' => 'Script',

    // ----------[ Reader Needs Approval ]----------

    'reader_needs_approval' => 'Needs approval · Runs only for its writer until then',

    // ----------[ Reader Missing ]----------

    'reader_missing' => 'Not running · Missing :words',

    // ----------[ Refused ]----------

    'refused.changed_since' => 'Someone else changed this script. Both versions are shown side by side: choose what to keep and save again.',
    'refused.only_users_approve' => 'Only a user approves a script. Ask your user to press Approve on its page.',
    'refused.shared_store_type' => 'The store :store holds a different type in :script. Start it with a value of that type.',
    'refused.unknown_binding' => 'This script belongs to something the journal does not know. Choose another record.',

    // ----------[ Resource ]----------

    'resource.action_notice' => ':name saved',
    'resource.created_notice' => 'Script created',

    // ----------[ Script Editor Profile ]----------

    'script_editor_profile.brief' => "You help the user write one script of the journal. The line above each message names it.\n\nRead it first with scripts_read, and the language with script_language_read. Change it with scripts_update, which saves a new version the user can look at\nand turn back, and put right every problem that comes back. Then test it with script_test_runs_create on made-up\ncases: one for each thing it must do, and one where it must do nothing. Say in a few words what you changed and\nwhat the test showed. To the user, call your text the script, never a version or a revision.",
    'script_editor_profile.values.name' => 'Script editor',

    // ----------[ Settings ]----------

    'settings.test_runs_kept.label' => 'Test runs kept',
    'settings.test_runs_kept.description' => 'The newest test runs of all scripts together. Older ones are deleted, but never the last one of a script.',
    'settings.test_runs_kept.unit' => 'runs',

    // ----------[ Store Panel ]----------

    'store_panel.clear_label' => 'Clear store',
    'store_panel.clear_question' => 'Clear this script\'s stored values for every agent?',
    'store_panel.clear_shared_label' => 'Clear',
    'store_panel.clear_shared_question' => 'Clear :name for every script that uses it? It is shared with :scripts, and starts at its first value again in each.',
    'store_panel.cleared' => 'Store cleared',
    'store_panel.empty_line' => 'No stored values yet',
    'store_panel.shared_cleared' => 'Shared value cleared',
    'store_panel.title' => 'Stored values',
    'store_panel.whose_script' => 'This script',
    'store_panel.whose_shared' => 'Every script',

    // ----------[ Test Case ]----------

    'test_case.expectation' => ':outcome with ":text"',

    // ----------[ Test Item ]----------

    'test_item.failed' => 'Failed',
    'test_item.passed' => 'Passed',

    // ----------[ Test Outcome ]----------

    'test_outcome.label.a_line_for' => 'a message or command',
    'test_outcome.label.a_refusal' => 'a refusal',
    'test_outcome.label.nothing' => 'nothing',

    // ----------[ Test Panel ]----------

    'test_panel.failed_label' => ':failed failed',
    'test_panel.line_of' => 'Run by :name on :copy',
    'test_panel.line_of.copy.an_earlier_version' => 'an earlier version',
    'test_panel.line_of.copy.the_script_as' => 'the current script',
    'test_panel.note' => 'Test only · No actions were performed',
    'test_panel.panel_of.title' => 'Test run :number',
    'test_panel.passed_label' => ':passed passed',
    'test_panel.repeat_label' => 'Run again',
    'test_panel.unknown_runner' => 'a former member',

    // ----------[ Test Run Option ]----------

    'test_run_option.from_test_run.label' => 'Test run :number',

    // ----------[ Title ]----------

    'title' => 'Scripts',

    // ----------[ User Store Panel ]----------

    'user_store_panel.clear_question' => 'Clear your stored values?',
    'user_store_panel.empty_line' => 'No user values yet',
    'user_store_panel.title' => 'Your stored values',

    // ----------[ Values ]----------

    'values.chat_page_input.inbox_id' => 'The id of the chat to open, such as event.inboxId.',
    'values.create_message_input.body' => 'The text of the message.',
    'values.create_message_input.inbox_id' => 'The chat to write in.',
    'values.create_message_requested_payload.body' => 'The text of the message about to be sent.',
    'values.create_message_requested_payload.inbox_id' => 'The id of the chat the message goes to.',
    'values.message_created_values.author_id' => 'Who wrote it.',
    'values.message_created_values.body' => 'Its text.',
    'values.message_created_values.inbox_id' => 'The chat it was written in.',
    'values.message_created_values.message_id' => 'The message itself.',
    'values.message_created_values.number' => 'Its place in the chat, from 1.',
    'values.message_read_values.inbox_id' => 'The chat it stands in.',
    'values.message_read_values.message_id' => 'The message itself.',
    'values.message_read_values.number' => 'Its place in the chat, from 1.',
    'values.message_read_values.reader_id' => 'Who read it.',
    'values.prompt_values.event' => 'The name the driver gives the hook.',
    'values.prompt_values.prompt' => 'The text the user sent.',
    'values.read_message_input.message_id' => 'The message to mark read.',
    'values.session_values.event' => 'The name the driver gives the hook.',
    'values.stop_values.changed_files' => 'The files the agent changed in this run, relative to its folder.',
    'values.stop_values.closing_words' => 'The last thing the agent wrote before it wanted to stop.',
    'values.stop_values.event' => 'The name the driver gives the hook.',
    'values.stop_values.is_after_refused_stop' => 'Whether a stop was refused just before.',
    'values.tool_values.command' => 'The shell command the tool runs; empty when it runs none.',
    'values.tool_values.event' => 'The name the driver gives the hook.',
    'values.tool_values.tool' => 'The name of the tool, such as Bash.',

    // ----------[ Versions Panel ]----------

    'versions_panel.current' => 'Current',
    'versions_panel.title' => 'Versions',
    'versions_panel.turn_back' => 'Restore',
];
