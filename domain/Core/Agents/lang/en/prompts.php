<?php

declare(strict_types=1);

return [
    // ----------[ Classify Commands ]----------

    'classify_commands' => 'Classify with :tool within :limit tool uses, each as shown and with every action it takes: :commands',

    // ----------[ Classify Commands First ]----------

    'classify_commands_first' => 'Classify these shell commands with :tool first, each as shown: :commands.',

    // ----------[ Copy Anew ]----------

    'copy_anew' => 'Your copy of the project was cleaned up after your report, and you work in a new one now. Loose files and what git ignores, such as files in storage, are gone, also those you remember.',

    // ----------[ Copy Behind ]----------

    'copy_behind' => '{1} Your copy misses 1 commit of :base.|[2,*] Your copy misses :count commits of :base.',

    // ----------[ Copy Behind Files ]----------

    'copy_behind_files' => 'Both changed :files. Take :base in with a merge before you go on.',

    // ----------[ Files More ]----------

    'files_more' => 'and :count more',

    // ----------[ Copy Behind None ]----------

    'copy_behind_none' => 'None touches a file you changed. Merge :base before you finish.',

    // ----------[ Cut Off ]----------

    'cut_off' => 'The journal restarted and cut off your turn. Your last step may not have run, and subagents of your own have stopped: check that first, then go on.',

    // ----------[ Ends Programs By Name ]----------

    'ends_programs_by_name' => 'Refused: this ends every program that fits a name, also the open ones of your user. Stop a process of your own with processes_stop, or end one exact number you checked with ps -p, such as kill 1234.',

    // ----------[ Health Alert ]----------

    'health_alert' => 'The journal you run in is over a limit: :title, now :value where :limit is the most.',
    'health_alert.act' => 'Is it a program of yours? Stop it now. Settings, Health in the journal shows more.',
    'health_alert.act_journal' => 'Did you start it, and are you done with it? Take it down, in its own folder. Otherwise leave it alone: it is for whoever started it, so ask your user.',
    'health_alert.cause' => 'Takes most: :cause, :value (:facts).',

    // ----------[ Instructions Changed ]----------

    'instructions_changed' => 'Your instructions in the journal changed. Read them again with :tool.',

    // ----------[ Instructions Gone ]----------

    'instructions_gone' => 'These parts of your instructions no longer hold: :names.',

    // ----------[ Instructions Replaced ]----------

    'instructions_replaced' => "These parts of your instructions in the journal changed. They replace the parts of the same name you read; the rest stays as it is.\n\n:pieces",

    // ----------[ Message At A Stop ]----------

    'message_at_a_stop' => 'A new message came in; work on it before you stop. What you just wrote was sent, so do not repeat it.',

    // ----------[ Wait For Native Agent ]----------

    'wait_for_native_agent' => 'Wait for this subagent to finish before ending your turn. Its Journal access ends with your turn. Use agents_dispatch for work that needs to keep going after you stop.',

    // ----------[ Message Elsewhere ]----------

    'message_elsewhere' => 'A new message in another chat, where nobody sees what you write here. Answer a user now with messages_create, repliesToMessage with its id. One of an agent comes again in a turn of its own: act on it now only if it cannot wait. Then go on.',

    // ----------[ Message Waiting ]----------

    'message_waiting' => 'A message waits for you in the journal and comes with this line. Answer it.',

    // ----------[ Message While Working ]----------

    'message_while_working' => 'A new message came in; take it into account from here on.',

    // ----------[ New Message ]----------

    'new_message' => "New message:\n\n:message",

    // ----------[ News Waiting ]----------

    'news_waiting' => 'The journal has news for you, which comes with this line. Go on with it.',

    // ----------[ No Waiting ]----------

    'no_waiting' => 'Do not wait in the shell. A process you started with processes_start tells you when it ends: go on with other work, or wait for it with processes_await, end your turn and you are started again.',

    // ----------[ Outside Own Folder ]----------

    'outside_own_folder' => 'Refused: :paths lies outside your own folder :folder. Search and read only inside it, with paths in it. Your user can allow reading outside it in the settings of the chat.',

    // ----------[ Own Script ]----------

    'own_script' => 'You run a script you wrote yourself. Before you write another one, look in the codebase whether something for this already exists.',

    // ----------[ Own Script More ]----------

    'own_script_more' => ' and :count more',

    // ----------[ Own Script With Commands ]----------

    'own_script_with_commands' => 'You run a script you wrote yourself. Before you write another one, look whether something for this already exists: in the codebase, or in the commands the project declares: :commands.',

    // ----------[ Process Check ]----------

    'process_check' => 'Check your command ":name" (process :process). It has run for :minutes min. Last output: :output. Processor: :processor. Is it still doing useful work that will end, or is it stuck or in an endless loop? Look with processes_read.',
    'process_check.choices' => 'Stuck: processes_stop. Fine: processes_await; without an answer it is stopped after :minutes min. A server that has to stay on: give it the type server with processes_update, and you are not asked again.',
    'process_check.idle' => 'not in use',
    'process_check.minutes_ago' => ':minutes min ago',
    'process_check.nothing' => 'none yet',
    'process_check.of_child' => ':agent still runs ":name" (process :process), for :minutes min now. Last output: :output. Processor: :processor. Look with processes_read whether it moves. Stuck: processes_stop, or write to :agent. Fine: go on.',
    'process_check.started_agent' => 'Check your subagent’s command ":name" (process :process). It has run for :minutes min. Last output: :output. Processor: :processor. Is it still doing useful work that will end, or is it stuck? Look with processes_read.',
    'process_check.unknown' => 'unknown',
    'process_check.working' => 'in use',

    // ----------[ Process Ended ]----------

    'process_ended' => 'Your process ":name" ended with code :code. Read what it printed with processes_read, process :process.',

    // ----------[ Process Ended Without Code ]----------

    'process_ended_without_code' => 'Your process ":name" (process :process) ended, but with which code is not known. Read what it printed with processes_read.',

    // ----------[ Process Idle ]----------

    'process_idle' => 'Your process ":name" (process :process) did nothing for :minutes min, so the journal stopped it as stuck. Read its output with processes_read. When it has to wait that long, start it again with the type wait.',

    // ----------[ Process Killed ]----------

    'process_killed' => 'Your process ":name" (process :process) was killed, code 137. Often it needs more memory than it may use. Read what it printed with processes_read, then give it less to do at once.',

    // ----------[ Process Line ]----------

    'process_line' => 'Your agents have waited :minutes min together for a place to run a process: :agents. These processes hold the places:',
    'process_line.agent' => ':name (:minutes min)',
    'process_line.choices' => 'Is one of them stuck? Look with processes_read, and stop it with processes_stop to let the next one start. You hear of this line again once the wait has doubled.',
    'process_line.holder' => '- ":name" (process :process) of :agent: runs for :minutes min. Processor: :processor. Last output: :output.',
    'process_line.holder_elsewhere' => '- ":name" (process :process) of :agent in another chat: runs for :minutes min. Processor: :processor.',
    'process_line.last' => ' Last line: :line',

    // ----------[ Process Stop Failed ]----------

    'process_stop_failed' => 'Your command ":name" (process :process) could not be stopped. Check whether it still runs and end it yourself in your shell.',

    // ----------[ Process Stopped ]----------

    'process_stopped' => 'Your process ":name" (process :process) was stopped.',
    'process_stopped.agent_stopped' => 'Your process ":name" (process :process) was stopped together with your turn. Start it again only when you still need it.',
    'process_stopped.by' => 'Your process ":name" (process :process) was stopped by :stopper.',
    'process_stopped.container_gone' => 'Your process ":name" (process :process) was stopped, as the container it ran in is gone. Start it again if you still need it.',
    'process_stopped.driver' => 'Your process ":name" (process :process) was stopped by the program you run in, not by the journal. Start it again if you still need it.',
    'process_stopped.run_ended' => 'Your process ":name" (process :process) was stopped, as the run it belonged to ended. Start it again if you still need it.',
    'process_stopped.together' => ':stopper stopped all your processes: :processes. Start one again only when you still need it.',
    'process_stopped.unanswered' => 'Your process ":name" (process :process) was stopped, as you did not answer when the journal asked you to check on it. Start it again if you still need it, and read it with processes_read when you are asked.',
    'process_stopped.yourself' => 'You stopped your process ":name" (process :process).',

    // ----------[ Process Unreachable ]----------

    'process_unreachable' => 'The journal cannot see whether your command ":name" (process :process) still runs. If it does, end it in your shell.',

    // ----------[ Reacted ]----------

    'reacted' => ':name reacted :reaction to your message :message. Does it say yes to something you asked or offered? Do that. Otherwise it needs no answer: go on, or end with just `Done.`, which nobody sees.',

    // ----------[ Read Overview ]----------

    'read_overview' => 'Read your overview with :tool before anything else: it holds what you need to go on.',

    // ----------[ Read Overview First ]----------

    'read_overview_first' => 'Read your overview with :tool first.',

    // ----------[ Refused ]----------

    'refused.process_not_running' => 'Pass the id processes_start gave you.',
    'refused.wait_of_native_agent' => 'When you stop, your result goes to the agent that started you. Read the process with processes_read until it ended, then go on.',

    // ----------[ Reply Before Stop ]----------

    'reply_before_stop' => 'Message :number has no answer yet. Answer it with messages_create, repliesToMessage :message; when what you just wrote answers it, a reaction is enough. Then stop without a word about it.',

    // ----------[ Reply Covered ]----------

    'reply_covered' => 'Your answer also counts for message :number. Did you never see that one? Read it with messages_read, message :message, and answer it.',

    // ----------[ Reply Dropped ]----------

    'reply_dropped' => 'You had already answered message :message, so this second answer was not sent.',

    // ----------[ Reply Elsewhere Before Stop ]----------

    'reply_elsewhere_before_stop' => 'Message :number in inbox :inbox has no answer yet, and nobody there sees what you write here. Answer it there with messages_create, repliesToMessage :message, or react to it. Then stop without a word about it.',

    // ----------[ Reply First ]----------

    'reply_first' => 'First answer message :number: messages_create, repliesToMessage :message, or a reaction.',

    // ----------[ Reply Uses Left ]----------

    'reply_uses_left' => 'Message :number still waits: :left tool uses left to answer it.',

    // ----------[ Reply Within ]----------

    'reply_within' => 'Answer message :number within :limit tool uses: messages_create, repliesToMessage :message, or a reaction.',

    // ----------[ Report Before Stop ]----------

    'report_before_stop' => 'Report to your parent first: answer message :message in inbox :inbox with messages_create, with what you found or changed. Then stop.',

    // ----------[ Secret In Process ]----------

    'secret_in_process' => 'Run a command with a secret through processes_start, the token in quotes: there the program gets the value.',

    // ----------[ Secret In Started Agent ]----------

    'secret_in_started_agent' => 'This command did not run: a subagent of your own program cannot use a secret. Leave the command to the agent that started you.',

    // ----------[ Secret Not Filled ]----------

    'secret_not_filled' => 'This command did not run: :secrets would stay a token there. Put it in an argument of a program, outside a loop, a subshell, a variable and a here-document. For a file, use printf with the token in quotes.',

    // ----------[ Slow Query Summary ]----------

    'slow_query_summary' => '{1} :count new slow query. Read it with system_log_index.|[2,*] :count new slow queries. Read them with system_log_index.',

    // ----------[ Start As Process ]----------

    'start_as_process' => 'Run a test, a check or a build with processes_start, in a line of its own, so the user can follow it. It tells you when it ends.',

    // ----------[ Started Agent Answer ]----------

    'started_agent_answer' => "This is the answer of your subagent :name; no other comes, so use it or tell it now [inbox=:inbox, message=:message]:\n\n:body",

    // ----------[ Started Agent Copy Anew ]----------

    'started_agent_copy_anew' => 'The copy of :name was cleaned up after its report, so it works in a new one. Its loose files, and what git ignores, are gone; it reads so too. Does a copy have to stay? Set isKept with agents_update.',

    // ----------[ Started Agent Copy Behind ]----------

    'started_agent_copy_behind' => '{1} The copy of :names misses 1 commit of :base, and both changed :files. Have it merge :base.|[2,*] The copy of :names misses :count commits of :base, and both changed :files. Have it merge :base.',

    // ----------[ Started Agents Copy Behind ]----------

    'started_agents_copy_behind' => '{1} The copies of :names miss 1 commit of :base, and both changed :files. Have them merge :base.|[2,*] The copies of :names miss :count commits of :base, and both changed :files. Have them merge :base.',

    // ----------[ Started Agent Question ]----------

    'started_agent_question' => "Your subagent :name asks you this and waits for your answer. Give it with messages_create, repliesToMessage :message [inbox=:inbox, message=:message]:\n\n:body",

    // ----------[ Started Agent Silent ]----------

    'started_agent_silent' => ':name has done nothing for :minutes minutes on its work in inbox :inbox. Read its chat, then send it on or stop it.',

    // ----------[ Started Agent Stopped Unreported ]----------

    'started_agent_stopped_unreported' => ':name stopped without its report in inbox :inbox. Read its chat, then ask it to report or take the work over.',

    // ----------[ Started Agent Words ]----------

    'started_agent_words' => "{1} Subagent :name at work, not its answer [inbox=:inbox, message=:message]:\n\n:body|[2,*] Subagent :name at work wrote :count times, not its answer. The last [inbox=:inbox, message=:message], the others with messages_index:\n\n:body",

    // ----------[ Tools Changed ]----------

    'tools_changed' => "These tools of the journal changed since you loaded them, and the description you have stays the old one. Go by this:\n:changes",

    // ----------[ Tools Changed More ]----------

    'tools_changed_more' => 'These tools changed since you loaded them, and :count others: :names. Read how one works now with :tool before you use it.',

    // ----------[ Tools Changed Names ]----------

    'tools_changed_names' => 'These tools changed since you loaded them: :names. Read how one works now with :tool before you use it.',

    // ----------[ Turn Stopped ]----------

    'turn_stopped' => 'Your turn was stopped. Stop working now and wait for the next message.',

    // ----------[ Unnamed Started Agent Answer ]----------

    'unnamed_started_agent_answer' => "This is the answer of your subagent; no other comes, so use it or tell it now [inbox=:inbox, message=:message]:\n\n:body",

    // ----------[ Unnamed Started Agent Question ]----------

    'unnamed_started_agent_question' => "Your subagent asks you this and waits for your answer. Give it with messages_create, repliesToMessage :message [inbox=:inbox, message=:message]:\n\n:body",

    // ----------[ Unnamed Started Agent Words ]----------

    'unnamed_started_agent_words' => "{1} Your subagent at work, not its answer [inbox=:inbox, message=:message]:\n\n:body|[2,*] Your subagent at work wrote :count times, not its answer. The last [inbox=:inbox, message=:message], the others with messages_index:\n\n:body",

    // ----------[ Work Stopped ]----------

    'work_stopped' => 'Your turn before this one was stopped. Leave that work, and take it up only when you are asked for it again.',
];
