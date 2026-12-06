<?php

declare(strict_types=1);

// The texts Core puts in an agent's context, by subject: short, one line where it can, and in plain words.
return [
    'stop' => [
        'checks_running' => 'Final checks are running: your job stays open until the host reports them',
        'checks_unresolved' => 'The final checks proved neither a pass nor a failure: stop again',
        'refused' => "A stop condition refused the stop:\n{conditions}",
        'held' => 'Your final checks failed three times the same way: your job is held for repair and your parent is '
            ."told\n{conditions}",
        'script_waits' => 'The stop script waits for the host: you are woken to stop again',
        'script_returned' => 'The stop script sent you back: {evidence}',
        'script_held' => 'Your job is held for repair and your parent is told: {reason}',
        'work_waiting' => "New work came in while you worked; carry on with it before you stop:\n{work}",
        'definitions_changed' => 'a definition the stop script uses changed since the profile was activated',
        'unchanged_returns' => "the stop script sent you back three times with no change\n{evidence}",
    ],
    'shell' => [
        'nothing_started' => 'Nothing in this request started.',
        'refused' => '{code}: {reason} {notice} Correction: {correction}',
        'refused_held' => '{code}: {reason} {notice} Correction: {correction} Request {request}. Next: {next}',
        'no_project_on_host' => 'You cannot run shell commands on this host without a project.',
        'output_needs_project' => 'Keeping this command\'s full output needs a project.',
        'choose_project' => 'Ask the owner to assign a project.',
        'unreadable' => 'The line could not be read whole.',
        'output_hidden' => 'Its output would be hidden.',
        'run_unpiped' => 'Run it unpiped and read its stored output.',
        'disk_full' => 'The output disk is full.',
        'disk_unknown' => 'The output disk does not say how much room it has, so a command that can outlast your wait does not start.',
        'free_disk' => 'Free space on the output disk, then run it again.',
        'host_runs_nothing' => 'This host does not run lines.',
        'use_runner_host' => 'Use a host whose runner is on.',
        'run_at_phase_end' => 'Run it at the end of the phase.',
        'not_permitted' => 'Your permissions do not admit {classes}.',
        'ask_owner' => 'Ask the project owner, or leave the part out.',
        'key_reused' => 'This key was used for another line.',
        'new_key' => 'Use a new key.',
        'run_stale' => 'The earlier run with this key no longer holds: {reason}',
        'retry_when_readable' => 'Try again once the rules can be read.',
        'keyword_missing' => 'A keyword is missing here.',
        'unexpected_after_command' => 'Unexpected {token} after a command.',
        'command_missing_at_end' => 'A command is missing at the end of the line.',
        'command_missing' => 'A command is missing here.',
        'redirect_without_target' => 'A redirect has no target.',
        'heredoc_without_body' => 'A here-document has no body.',
        'not_closed' => 'The {construct} opened here is not closed.',
        'function_arguments' => 'A function name is followed by arguments.',
        'case_terminator_outside' => 'A case terminator ;; stands outside a case.',
        'separator_misplaced' => 'A ; stands where a command should be.',
        'unexpected' => 'Unexpected {token}.',
        'function_without_body' => 'A function definition has no body.',
        'reserved_word' => "The reserved word '{word}' stands where a command should.",
        'word_missing' => 'A word is missing.',
        'not_closed_by' => "The '{opener}' opened here is not closed by '{terminator}'.",
        'nested_backtick' => 'A backtick substitution inside another is not supported.',
        'function_unsupported' => 'A function definition is not supported.',
        'option_statement_unsupported' => "The shell option statement '{statement}' is not supported.",
        'construct_unsupported' => "The shell construct '{construct}' is not supported.",
        'arithmetic_unsupported' => 'An arithmetic command (( )) is not supported.',
        'array_assignment_unsupported' => 'An array assignment is not supported.',
        'ends_inside' => 'The line ends inside {what}.',
        'expansion_without_name' => 'A parameter expansion names no parameter.',
        'past_limit' => 'The line is past the analysis limit of {limit}.',
        'redirect_target_dynamic' => 'A redirect target is only known when the command runs.',
        'special_file' => 'The redirect endpoint {endpoint} is a special file with unknown effects.',
        'construct_unknown_effect' => 'This construct is not supported, so what it runs is unknown.',
        'too_deep' => 'Wrappers and nested shells go deeper than the analysis allows.',
        'source_unseen' => '{program} runs source this analysis cannot see.',
        'git_option' => 'The git option {option} changes configuration, the executable or the pager, or is not declared.',
        'composer_callback' => 'The Composer callback {callback} in {binding} is not declared.',
        'wrapper_option' => '{wrapper} has no declared option {option}.',
        'xargs_source' => 'xargs puts its input into the shell source, which is not known here.',
        'script_unread' => '{program} runs a script, a here-document or its input, which are not read here.',
        'inline_source_dynamic' => 'The source given to {program} -c is only known when it runs.',
        'find_without_end' => 'find {option} has no command ended by ; or +.',
        'setting_changes_program' => 'Setting {name} changes which program runs or how it starts.',
        'no_rule_for_program' => 'No rule declares the program {program}.',
        'no_rule_accepts' => 'No rule of {program} accepts these words.',
        'program_dynamic' => 'The program name is only known when the command runs.',
        'no_journal_route' => 'The journal is not run from a shell: use its MCP tools.',
        'option_undeclared' => 'The option {option} is not declared.',
        'operand_refused' => 'The word {word} is not an accepted operand.',
        'operand_with_expansion' => 'A word with an expansion is not an accepted operand.',
        'operands_required' => '{count} operands are required here.',
        'option_required' => 'The option {option} is required here.',
        'rules_unreadable' => 'The project rules could not be read.',
        'rules_conflict' => 'The active rules conflict: {conflict}',
        'rule_declared_twice' => 'The command rule {rule} is declared by {first} and by {second}.',
        'rules_overlap' => 'The command rules {first} ({first_scope}) and {second} ({second_scope}) both match {words} with '
            .'words that overlap; make their grammars disjoint or replace one exactly.',
        'plan_incomplete' => 'Only a command line read whole can be planned.',
        'plan_unknown_segment' => 'A command line with an unknown part cannot be planned.',
        'plan_unsupported_node' => 'The {type} node {node} cannot be planned.',
        'plan_dynamic_word' => 'A word of node {node} is only known when it runs.',
        'phase_timing' => 'Plan {plan} phase {phase} still has {tasks}; tests and checks run at the end of the phase.',
    ],
    'skills' => [
        'read' => 'Before your work, load each of these skills whole with your skill tool, within {left} tool uses: {skills}.',
        'read_now' => 'Your tool uses are spent: load {skills} with your skill tool now; changes wait until you do',
    ],
    'reminders' => [
        'more' => '{count} more reminders did not fit this context; read your memories with memories_list.',
    ],
    'questions' => [
        'answered' => 'Your question {question} was answered: read the answer with questions_read',
    ],
    'root' => [
        'guide' => 'Run overview_read now to see what waits for you and what you hold. Use start_process for every test, every build and any other command you expect to run for a long time; even a single fast test goes through it. Use plain Bash for short work such as reading a file, searching source or a quick static check. start_process runs one command of plain words at a time: no pipes, lists, redirects or background operators. It answers an output number at once: keep it and go on with your work, then read the output with outputs_read and that number, and read the end notice for the exit and the reader verdict. A lost reply is retried with the same arguments and request key; a new attempt takes a fresh key. If the journal cannot classify a command, leave it unrun: find out what it does from its script or documentation and propose its command type, then retry once it is active. To stop a watched command, ask the owner to press Stop on its card.',
        'start_process_only' => 'This line contains a test or build. Nothing ran. Start each test or build separately with start_process.',
    ],
    'projects' => [
        'arrived' => 'Your commands run in {folder}, the project you work in. Use absolute paths with your file tools.',
    ],
    'restart' => [
        'asked' => 'The owner changed your settings. Finish the step you are on and end your turn now: you are started again at once on the new settings, with this conversation.',
        'refused' => 'Refused: you were asked to stop for a restart. End your turn now.',
        'woken' => 'You were restarted on the new settings ({settings}). Carry on where you stopped.',
    ],
    'processes' => [
        'output_ended' => 'Output {number} has ended with the result {result}: read it with outputs_read to take the result in.',
        'classify' => 'You ran {programs}, which the journal does not know yet. Classify each with shell_commands_classify '
            .'(tool, script, test, check or build) within {left} tool uses.',
        'write_reader' => '{programs} still have no reader, which turns their output into a result. Write one now with '
            .'shell_commands_write_reader if you like (the journal-shell-readers skill says how), or carry on.',
        'classify_now' => 'Classify {programs} with shell_commands_classify (tool, script, test, check or build) before you go on.',
        'pipe_dropped' => 'Started without the pipe and what came after it: start_process does not run pipes. Read the '
            .'whole output with outputs_read.',
    ],
    'subagents' => [
        'stopped' => 'Your subagent {agent} stopped in session {session}: read what it sent in the inbox you share, '
            .'and send it a message there to give it more work.',
        'dispatch_set_on' => 'Dispatch is set on for this agent, by its owner or its profile.',
    ],

    'scripts' => [
        'rehearsal_stop' => '{reason}',
        'guidance' => '{text}',
        'owner_request' => <<<'TEXT'
            Work on the script for profile {profile}. Use the script tools available to you.
            Reply to the owner by beginning your final words with [reply:{inbox}:{number}].

            {body}
            TEXT,
    ],
    'messages' => [
        'terminal_wake' => "New work from the Journal:\n{work}",
        'terminal_prompt' => "A message arrived in the Journal. Read it with messages_read_unread and reply there.\n\n{body}",
        'attention' => 'Something new waits for you in the journal: read your new messages with messages_read_unread '
            .'and answer them with messages_send',
        'unread' => 'You have {count} new message(s): read them with messages_read_unread within {left} tool uses',
        'read_now' => 'You have {count} new message(s) and your tool uses are spent: read them now with '
            .'messages_read_unread, then go on',
        'reply' => 'Answer message {message} of inbox {inbox} within {left} tool uses: reply with messages_send, or '
            .'react with message_reactions when the replies already say it all',
        'answer_now' => 'Your tool uses are spent: answer message {message} of inbox {inbox} now, with messages_send, or '
            .'with message_reactions when it needs nothing more, then go on',
    ],
    'access' => [
        'refused' => 'Not allowed: {reason}',
        'revoked' => 'Not allowed: the profile revision this session started from was retired, so it uses no more tools. Stop now.',
        'policy_denies' => 'The policy denies {operation}.',
        'protected_path' => '{operation} reaches a protected path, which no policy grants.',
        'unclassified' => '{operation} declares no access or an operand that cannot be judged, so it cannot be granted.',
        'granted_by_name' => '{operation} is granted by name.',
        'scope_missing' => '{operation} needs {access} on {target}, which this policy does not grant.',
        'granted_where_it_acts' => 'Every access {operation} needs is granted where it acts.',
        'no_application_command' => '{command} is no application command.',
        'no_profile_limits_actor' => 'No start profile limits this actor.',
        'no_profile_limits_read' => 'No start profile limits this read.',
        'profile_denies' => 'The profile denies {name}.',
        'resolver_checks_records' => '{name} checks every record it shows.',
        'profile_grants_read' => 'The profile grants the read.',
        'profile_holds_for_it' => 'The profile holds {name} for it.',
        'profile_does_not_grant' => 'The profile does not grant {name}.',
        'profile_holds' => 'The profile holds {name}.',
        'profile_does_not_hold' => 'The profile does not hold {name}.',
        'profile_grants_pair' => 'The profile grants the pair.',
        'profile_does_not_grant_pair' => 'The profile does not grant the pair.',
    ],
    'drivers' => [
        'rewrite_refused' => 'This driver cannot run a rewritten command without asking first: run {line} instead',
        'driver_subagents' => "Your driver's own subagents never run here (rule 36): start a helper or a worker through the journal instead",
        'delivered_skill' => 'Your skills are read-only, the journal writes them: ask for a change through the journal',
    ],
];
