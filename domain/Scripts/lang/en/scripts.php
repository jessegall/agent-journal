<?php

declare(strict_types=1);

return [
    // ----------[ Language ]----------

    'language.evaluation.command_of.failure' => 'The command :name could not be built: :reason',
    'language.script_name_resolver.problem_with.unknown_command' => 'No command is named :name.',
    'language.validator.command.unknown_value' => ':command takes no value :name.',
    'language.validator.command.missing_value' => ':command needs the value :name.',
    'language.validator.command.wrong_type' => ':name takes a :type.',
    'language.grammar.parsers.syntax_reader.takes_value' => 'Expected one value: a quoted text, a number or a field.',
    'language.validator.refuse_under_event' => ':words only stands in a hook handler: an event has happened and cannot be refused.',
    'language.script_layout_validator.global_scope_place' => 'GLOBAL SCOPE stands under the USE lines, above the blocks.',
    'language.script_layout_validator.local_scope' => 'LOCAL SCOPE stands directly above its block.',
    'language.script_layout_validator.no_blank_among_uses' => 'No blank line stands among the USE lines.',
    'language.script_layout_validator.one_blank_between_parts' => 'One blank line stands between two parts of a script and between two blocks.',
    'language.script_layout_validator.uses_on_top' => 'USE lines stand together at the top.',
    'language.grammar.nodes.comparison.type' => ':words cannot be used with a :type here.',
    'language.grammar.parsers.condition.next_words' => 'After :word comes :next.',
    'language.grammar.parsers.operand.following_word' => ':word only stands after :before.',
    'language.grammar.parsers.operand.list.close' => 'Expected ) after the values of a list.',
    'language.grammar.parse_cursor.expect_words.reason' => 'Expected :words.',
    'language.script_name_resolver.problem_with.unknown_scope' => 'No scope is named :name.',
    'language.script_tester.test_agent' => 'Test agent',
    'language.validator.second_global_scope' => 'A script has one GLOBAL SCOPE. Use LOCAL SCOPE in a handler for another one.',
    'language.validator.trigger_outside_scope' => ':trigger never happens for the actors of :scope.',
    'language.grammar.parsers.statement.top_level' => ':words stands only at the top of a script, outside every handler.',
    'language.guide.comparison_line' => '- :words: :help',
    'language.guide.trigger_line' => '- :name: :values',
    'language.script_name_resolver.problem_with.add_use' => ':name is not known here. Add USE :group.',
    'language.script_name_resolver.problem_with.two_groups' => ':name stands in two groups you use. Write it out in full.',
    'language.script_name_resolver.problem_with.unknown' => 'No trigger is named :name.',
    'language.validator.field.refuse' => 'This handler reads its values as :values, not as :path.',
    'language.validator.field.unknown_value' => ':values has no value :name.',
    'language.validator.unknown_use' => 'No trigger stands in the group :group.',
    'language.grammar.parsers.syntax_reader.takes_arguments' => 'Expected named values in parentheses.',
    'language.grammar.parsers.syntax_reader.takes_name' => 'Expected a name, such as the name of a command.',
    'language.grammar.parsers.syntax_reader.takes_named_value' => 'A value is written as name: value.',
    'language.grammar.parsers.syntax_reader.takes_text' => 'Expected one quoted text.',
    'language.grammar.parsers.syntax_reader.text_too_long' => 'A text holds 4096 characters at most.',
    'language.grammar.parse_cursor.close.reason' => ':keyword has no END.',
    'language.grammar.parse_cursor.enter.refuse' => 'IF nests four deep at most.',
    'language.grammar.parse_cursor.next.refuse.a_text_has' => 'A text has no closing quote.',
    'language.grammar.parse_cursor.next.refuse.means_nothing_here' => ':text means nothing here.',
    'language.grammar.parsers.condition.parse.refuse' => 'Unexpected :cursor in the condition.',
    'language.grammar.parsers.condition.term.expect' => 'Expected ).',
    'language.grammar.parsers.handler.begins_with_on' => 'A handler begins with ON and a trigger.',
    'language.grammar.parsers.operand.literal.refuse' => ':token is not a value or a field.',
    'language.grammar.parsers.operand.parse.refuse' => 'Expected a value or a field.',
    'language.grammar.parsers.statement.parse.refuse' => 'Expected a statement.',
    'language.guide.text' => "A script holds USE lines and handlers. A handler starts with ON and a trigger, and ends with END:\n\nUSE Journal.Agents.Hooks\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nON PromptSubmitted\n  IF hook.prompt IS \"deploy\"\n    SEND \"Read the rollout checklist first.\"\n  ELSE\n    SEND \"Say what you are about to change.\"\n  END\nEND\n\nUSE names a group of triggers and makes them known by their last part. Without it a trigger is written out in full, such as Journal.Agents.Hooks.PromptSubmitted. GLOBAL SCOPE says whom the script runs for; without it, it runs for nobody.\n\nStatements, one to a line:\n:statements\n\nConditions compare a value with these:\n:comparisons\nAND, OR, NOT and parentheses join them, as deep as you like. A yes or no value alone is a condition. There is no null: IS EMPTY asks whether something is there.\n\nA hook handler reads the values of its trigger as hook, an event handler as event:\n:triggers\n\nA text stands in double quotes. A line that starts with # is a note.",
    'language.syntax_error' => 'Line :script_line: :reason',

    // ----------[ Keywords ]----------

    'keywords.dispatch_keyword.help' => 'DISPATCH CreateMessage(inboxId: event.inboxId, body: "text") runs a command a domain lets scripts run, as the actor; one value needs no name: DISPATCH ReadMessage event.messageId.',
    'keywords.send_keyword.help' => 'SEND "text" gives the actor the text: an agent reads it in its work. {hook.command} in the text puts that value in.',
    'keywords.deny_keyword.help' => 'DENY "text" refuses what the hook was about to let happen, with your words. Only in a hook handler.',
    'keywords.stop_keyword.help' => 'STOP ends the turn of the agent. Only in a hook handler.',
    'keywords.require_keyword.help' => 'REQUIRE condition goes on when it holds, and else ends the handler there, quietly.',
    'keywords.global_scope_keyword.help' => 'GLOBAL SCOPE Journal.Actors.Scope.Agent says whom every handler of the script runs for.',
    'keywords.local_scope_keyword.help' => 'LOCAL SCOPE Journal.Actors.Scope.Agent, directly above an ON, says whom that handler runs for instead.',
    'keywords.on_keyword.help' => 'ON trigger, END runs the statements below it each time the trigger happens.',
    'keywords.use_keyword.help' => 'USE Journal.Agents.Hooks makes the triggers of that group known by their last part.',
    'keywords.if_keyword.help' => 'IF condition, ELSE, END runs the statements below it when the condition holds, and those after ELSE when it does not. They nest four deep.',

    // ----------[ Nodes ]----------

    'nodes.stop_node.reason' => 'A script ended the turn.',

    // ----------[ Comparisons ]----------

    'comparisons.equality_comparison.help' => 'The value is this one.',
    'comparisons.inequality_comparison.help' => 'The value is not this one.',
    'comparisons.membership_comparison.help' => 'The value is one of these, written as ("open", "started").',
    'comparisons.containment_comparison.help' => 'The text holds this, or the list does.',
    'comparisons.prefix_comparison.help' => 'The text begins with this.',
    'comparisons.suffix_comparison.help' => 'The text ends with this.',
    'comparisons.greater_than_comparison.help' => 'The number is greater than this.',
    'comparisons.at_least_comparison.help' => 'The number is this or greater.',
    'comparisons.less_than_comparison.help' => 'The number is less than this.',
    'comparisons.at_most_comparison.help' => 'The number is this or less.',
    'comparisons.empty_value_predicate.help' => 'There is nothing in it: no value, an empty text or an empty list. The number 0 is a value.',
    'comparisons.filled_value_predicate.help' => 'There is something in it.',

    // ----------[ Data ]----------

    'data.script_compilation.scope_notice' => 'No actors chosen yet. Add GLOBAL SCOPE Journal.Actors.Scope.Agent to run this script for every agent.',

    // ----------[ Dtos ]----------

    'dtos.actor_payload.id' => 'The id of the actor the handler runs for.',
    'dtos.actor_payload.name' => 'The name it goes by.',
    'dtos.actor_payload.type' => 'The scope of its type, such as Journal.Actors.Scope.Agent.',

    // ----------[ Actions ]----------

    'actions.delete_question' => 'Delete this script?',
    'actions.deleted' => 'Script deleted.',
    'actions.label' => 'New script',
    'actions.rename' => 'Rename',

    // ----------[ Controllers ]----------

    'controllers.repeat_test_run.done' => 'Test run again.',

    // ----------[ Creation Forms ]----------

    'creation_forms.label.name' => 'Name',
    'creation_forms.label.script' => 'Script',
    'creation_forms.placeholder.what_every_agent' => 'What every agent runs',
    'creation_forms.placeholder.what_the_script' => 'What the script is called',
    'creation_forms.submit' => 'Create script',
    'creation_forms.title' => 'New script',

    // ----------[ Empty Notice ]----------

    'empty_notice.text' => 'Scripts change how your agents behave. A script reacts to what an agent does and tells it what to do next.',
    'empty_notice.title' => 'No scripts yet',

    // ----------[ Frontend ]----------

    'frontend.color_schemes.darcula' => 'Darcula',
    'frontend.color_schemes.islands_dark' => 'Islands Dark',
    'frontend.color_schemes.islands_light' => 'Islands Light',
    'frontend.color_schemes.journal' => 'Journal',
    'frontend.flow.no' => 'no',
    'frontend.flow.yes' => 'yes',
    'frontend.reader.checks_as_you_type' => 'Checks as you type',
    'frontend.reader.colours' => 'Colours',
    'frontend.reader.colours_of_the_editor' => 'Colours of the editor',
    'frontend.reader.compilation_panel.check' => 'Check',
    'frontend.reader.compilation_panel.no_problems_found' => 'No problems found',
    'frontend.reader.compilation_panel.what_runs_is_what' => 'What runs is what you saved last.',
    'frontend.reader.compilation_panel.your_text_is_kept' => 'Your text is kept as it is. Choose a problem to go to its line.',
    'frontend.reader.ctrl_space_completes' => 'Ctrl Space completes',
    'frontend.reader.empty.a_script_reacts_to' => 'A script reacts to what an agent does. It starts with ON and the moment, such as ON StopRequested, and ends with END.',
    'frontend.reader.empty.no_script_yet' => 'No script yet',
    'frontend.reader.empty.start_from_an_example' => 'Start from an example',
    'frontend.reader.flow_panel.flow_of_the_script' => 'Flow of the script',
    'frontend.reader.flow_panel.from_before_the_problem' => 'From before the problem. It changes once the script is right again.',
    'frontend.reader.flow_panel.show_beside_the_script' => 'Show beside the script',
    'frontend.reader.flow_panel.show_large' => 'Show large',
    'frontend.reader.flow_panel.the_flow_shows_once_the_problems' => 'The flow shows once the problems are solved.',
    'frontend.reader.flow_panel.the_flow_shows_once_the_script' => 'The flow shows once the script does something.',
    'frontend.reader.line_was_just_changed' => 'Line :from was just changed.',
    'frontend.reader.lines_to_were_just' => 'Lines :from to :to were just changed.',
    'frontend.reader.ln_col' => 'Ln :line, Col :column',
    'frontend.reader.not_saved_yet' => 'Not saved yet',
    'frontend.reader.problems.line' => 'Line :line',
    'frontend.reader.save' => 'Save',
    'frontend.reader.saved' => 'Saved',
    'frontend.reader.script' => 'Script',
    'frontend.reader.take_that_version' => 'Take that version',
    'frontend.reader.test_cases.expected' => 'Expected',
    'frontend.reader.test_cases.got' => 'Got',
    'frontend.reader.test_cases.line' => 'Line :line',
    'frontend.reader.test_cases.noted_not_run' => 'Noted, not run: :commands',
    'frontend.reader.test_panel.no_test_run_yet' => 'No test run yet. An agent makes one: ask it to test this script.',
    'frontend.reader.test_panel.test_run' => 'Test run',
    'frontend.reader.this_script_was_changed' => 'This script was changed while you were typing.',
    'frontend.reader.undo' => 'Undo',

    // ----------[ Mcp ]----------

    'mcp.tools.create.description' => 'Saves a script, written in the script language, that runs on the hooks and events of every agent.',
    'mcp.tools.create.name.description' => 'A short name for the script.',
    'mcp.tools.create.source.description' => 'The script: ON a trigger, its statements, END.',
    'mcp.tools.create_test_run.cases.description' => 'The cases, 1 to 50, in their order.',
    'mcp.tools.create_test_run.closing_words.description' => 'The agent\'s last message before a stop.',
    'mcp.tools.create_test_run.command.description' => 'The shell command the hook is about.',
    'mcp.tools.create_test_run.description' => 'Tests a script\'s working copy on hooks you make up, each with what the script must do with it. Nothing the script does is carried out. The user sees the run beside the script.',
    'mcp.tools.create_test_run.expected.description' => 'What the script must do with it.',
    'mcp.tools.create_test_run.expected_text.description' => 'A text its line, refusal or command must hold.',
    'mcp.tools.create_test_run.is_after_refused_stop.description' => 'Whether the stop before this one was refused.',
    'mcp.tools.create_test_run.prompt.description' => 'The text the user sent.',
    'mcp.tools.create_test_run.script.description' => 'The id of the script.',
    'mcp.tools.create_test_run.situation.description' => 'The case in a few words, such as a stop with open tasks.',
    'mcp.tools.create_test_run.tool.description' => 'The tool the hook is about, such as Bash.',
    'mcp.tools.create_test_run.trigger.description' => 'The hook, as a script names it after ON.',
    'mcp.tools.delete.description' => 'Deletes a script.',
    'mcp.tools.delete.script.description' => 'The id of the script.',
    'mcp.tools.read.description' => 'Reads a script: the source that runs, its working copy, the problems in the working copy with their lines, and the language in one page.',
    'mcp.tools.read.script.description' => 'The id of the script.',
    'mcp.tools.update.description' => 'Changes a script; what is left out stays.',
    'mcp.tools.update.name.description' => 'A short name for the script.',
    'mcp.tools.update.script.description' => 'The id of the script.',
    'mcp.tools.update.working_copy.description' => 'The new text of the working copy: ON a trigger, its statements, END. It runs once a user saves it.',

    // ----------[ Navigation ]----------

    'navigation.label' => 'Scripts',

    // ----------[ Pages ]----------

    'pages.compilation.label' => 'Check',
    'pages.flow.label' => 'Flow',
    'pages.test.label' => 'Test',

    // ----------[ Panel ]----------

    'panel.panel_of.label' => 'Beside the script',

    // ----------[ Reader Meta ]----------

    'reader_meta' => 'Script',

    // ----------[ Resource ]----------

    'resource.action_notice' => ':name saved.',
    'resource.created_notice' => 'Script created.',

    // ----------[ Test Case ]----------

    'test_case.expectation' => ':outcome with ":text"',

    // ----------[ Test Item ]----------

    'test_item.failed' => 'Failed',
    'test_item.passed' => 'Passed',

    // ----------[ Test Outcome ]----------

    'test_outcome.label.a_line_for' => 'a line for the agent or a command',
    'test_outcome.label.a_refusal' => 'a refusal',
    'test_outcome.label.nothing' => 'nothing',

    // ----------[ Test Panel ]----------

    'test_panel.line_of' => 'Run by :name on :copy',
    'test_panel.line_of.copy.an_earlier_version' => 'an earlier version of the script',
    'test_panel.line_of.copy.the_script_as' => 'the script as it is now',
    'test_panel.note' => 'The script ran as it does for an agent, but nothing it gave was carried out.',
    'test_panel.panel_of.failed_label' => ':failed failed',
    'test_panel.panel_of.passed_label' => ':passed passed',
    'test_panel.panel_of.title' => 'Test run :number',
    'test_panel.repeat_label' => 'Run again',

    // ----------[ Test Run Option ]----------

    'test_run_option.from_test_run.label' => 'Run :number',

    // ----------[ Title ]----------

    'title' => 'Scripts',
];
