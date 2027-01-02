<?php

declare(strict_types=1);

return [
    // ----------[ Classify Commands ]----------

    'classify_commands' => 'Within :limit tool uses, classify these with :tool, each as shown, with every action it takes: :commands. Tell nobody; once answered, end with just `Done.`',

    // ----------[ Classify Commands First ]----------

    'classify_commands_first' => 'Classify these first with :tool, each as shown: :commands. Tell nobody.',

    // ----------[ Copy Anew ]----------

    'copy_anew' => 'Your copy was cleaned up after your report; you now work in a new one. Loose files and what Git ignores, such as in storage, are gone, also those you remember.',

    // ----------[ Copy Behind ]----------

    'copy_behind' => '{1} Your copy misses 1 commit of :base.|[2,*] Your copy misses :count commits of :base.',

    // ----------[ Copy Behind Files ]----------

    'copy_behind_files' => 'Both changed :files. Merge :base before you go on.',

    // ----------[ Files More ]----------

    'files_more' => 'and :count more',

    // ----------[ Copy Behind None ]----------

    'copy_behind_none' => 'None touches your files. Merge :base before you finish.',

    // ----------[ Dropped Out ]----------

    'dropped_out' => 'Your turn was cut off. Go on where you stopped, and do nothing twice.',

    // ----------[ Given Up ]----------

    'given_up' => ':name dropped out and did not come back after the last try. Nobody took over: :work. Give it to somebody, or start :name again.',

    // ----------[ Without Room ]----------

    'without_room' => ':name stopped, its provider has no room: :reason. It is started again at :time UTC. Wait for it.',
    'without_room.busy' => 'it is busy',

    // ----------[ Go On With Message ]----------

    'go_on_with_message' => 'Answer :message.',

    // ----------[ Go On After Stop ]----------

    'go_on_after_stop' => 'Your run stopped along with that of the agent that started you. Go on where you stopped.',

    // ----------[ Processes Stopped Along ]----------

    'processes_stopped_along' => 'These processes of yours no longer run, start again those you need: :names.',

    // ----------[ Cut Off ]----------

    'cut_off' => 'The journal restarted and cut off your turn. Your last step may not have run, and your own subagents stopped: check that first, then go on.',

    // ----------[ Prints Environment ]----------

    'prints_environment' => 'Refused: this prints the environment of a program, where keys stand. Use ps without e or -E, printenv NAME, or docker inspect --format \'{{.State.Status}}\' for one field.',

    // ----------[ Ends Programs By Name ]----------

    'ends_programs_by_name' => 'Refused: this ends every program with that name, also those of your user. Use processes_stop for your own, or end one exact number you checked with ps -p, such as kill 1234.',

    // ----------[ Folder Pending ]----------

    'folder_pending' => 'Your working folder is still being made. Keep changes inside your current folder and try again.',

    // ----------[ Health Alert ]----------

    'health_alert' => 'The journal is over a limit: :title, now :value, at most :limit.',
    'health_alert.act' => 'Is it yours? Stop it now. More under Settings, Health.',
    'health_alert.act_journal' => 'Did you start it, and are you done with it? Take it down, in its own folder. Otherwise leave it alone and ask your user.',
    'health_alert.cause' => 'Takes most: :cause, :value (:facts).',

    // ----------[ Instructions Changed ]----------

    'instructions_changed' => 'Your instructions changed. Read them again with :tool.',

    // ----------[ Instructions Gone ]----------

    'instructions_gone' => 'These parts of your instructions no longer hold: :names.',

    // ----------[ Instructions Replaced ]----------

    'instructions_replaced' => "These parts of your instructions changed. They replace those of the same name; the rest stays.\n\n:pieces",

    // ----------[ Inbox Refused ]----------

    'inbox_refused' => 'The inbox for your message was not made: :reason',

    // ----------[ Message At A Stop ]----------

    'message_at_a_stop' => 'A new message came in: work on it before you stop. What you just wrote was sent, so do not repeat it.',

    // ----------[ Starts Off ]----------

    'starts_off' => 'Your user switched off that you start agents. Do the work yourself, or ask your user.',

    // ----------[ Wait For Native Agent ]----------

    'wait_for_native_agent' => 'Wait for this subagent before you end your turn: its Journal access ends then. Use agents_dispatch for work that goes on after you stop.',

    // ----------[ Message Elsewhere ]----------

    'message_elsewhere' => 'A message in another chat, where nobody sees what you write here. From a user? Answer now with messages_create, repliesToMessage with its id. From an agent? It comes again in a turn of its own: act now only if it cannot wait. Then go on.',

    // ----------[ Message Waiting ]----------

    'message_waiting' => 'A message from the journal comes with this line. Do what it asks, then answer it.',

    // ----------[ Message While Working ]----------

    'message_while_working' => 'A new message; take it into account from here on.',

    // ----------[ Message Refused ]----------

    'message_refused' => 'Your message to inbox :inbox was not saved: :reason',

    // ----------[ New Message ]----------

    'new_message' => "New message:\n\n:message",

    // ----------[ News Waiting ]----------

    'news_waiting' => 'News from the journal comes with this line. Go on with it.',

    // ----------[ No Waiting ]----------

    'no_waiting' => 'Do not wait in the shell: a process of processes_start tells you when it ends. Go on with other work, or call processes_await and end your turn; you are started again.',

    // ----------[ Other Goals ]----------

    'other_goals' => '{1} 1 other goal.|[2,*] :count other goals.',

    // ----------[ Outside Own Folder ]----------

    'outside_own_folder' => 'Refused: :paths lies outside your folder :folder. Change files only inside it. Elsewhere you may read one file or list a folder, never keys, sign-ins or private files; your user sets this in the chat.',

    // ----------[ Too Much To Check ]----------

    'too_much_to_check' => 'Refused: this is more than the journal checks in one call. Split it into shorter commands, or fewer files in one patch.',

    // ----------[ Write Command Out ]----------

    'write_command_out' => 'Refused: the journal could not read this command. Write that command out in full.',

    // ----------[ Own Script ]----------

    'own_script' => 'You run a script of your own. Before the next one, look whether the codebase already has something for it.',

    // ----------[ Own Script More ]----------

    'own_script_more' => ' and :count more',

    // ----------[ Own Script With Commands ]----------

    'own_script_with_commands' => 'You run a script of your own. Before the next one, look whether something for it exists: in the codebase, or in the project\'s commands: :commands.',

    // ----------[ Process Check ]----------

    'process_check' => 'Check your process :process ":name": :minutes min, last output :output, processor :processor. Useful work that will end, or stuck or in a loop? Look with processes_read.',
    'process_check.choices' => 'Stuck: processes_stop. Fine: processes_await; without an answer it is stopped after :minutes min. A server that has to stay on: type server with processes_update, and you are not asked again.',
    'process_check.idle' => 'not in use',
    'process_check.minutes_ago' => ':minutes min ago',
    'process_check.nothing' => 'none yet',
    'process_check.of_child' => ':agent still runs process :process ":name": :minutes min, last output :output, processor :processor. Look with processes_read. Stuck: processes_stop, or write to :agent. Fine: go on.',
    'process_check.started_agent' => 'Check your subagent’s process :process ":name": :minutes min, last output :output, processor :processor. Useful work that will end, or stuck? Look with processes_read.',
    'process_check.unknown' => 'unknown',
    'process_check.working' => 'in use',

    // ----------[ Restart Held ]----------

    'restart_held' => ':name can’t restart yet, 10 minutes on: it waits for :processes. Stop one with processes_stop, or wait.',
    'restart_held.process' => 'process :process ":name"',

    // ----------[ Process Silent ]----------

    'process_silent' => 'Process :process works but prints nothing, so your user cannot follow it. Next time, :hint.',
    'process_silent.cargo' => 'run cargo test without -q',
    'process_silent.dotnet' => 'add --logger "console;verbosity=normal"',
    'process_silent.filter' => 'use grep --line-buffered or sed -u',
    'process_silent.go' => 'run go test -v',
    'process_silent.jest' => 'run jest --verbose',
    'process_silent.maven' => 'run mvn without -q',
    'process_silent.other' => 'turn progress output on',
    'process_silent.phpunit' => 'run PHPUnit without --no-progress',
    'process_silent.pytest' => 'run pytest -v',
    'process_silent.python' => 'run python -u',
    'process_silent.redirect' => 'do not redirect or tee the output into a file',
    'process_silent.tail' => 'do not pipe into tail, head or sort',

    // ----------[ Process Ended ]----------

    'process_ended' => 'Process :process ":name" ended with code :code. Read it with processes_read.',

    // ----------[ Process Ended Without Code ]----------

    'process_ended_without_code' => 'Process :process ":name" ended, with which code is not known. Read it with processes_read.',

    // ----------[ Process Idle ]----------

    'process_idle' => 'Process :process ":name" did nothing for :minutes min and was stopped as stuck. Read it with processes_read. Does it have to wait that long? Start it again with the type monitor.',

    // ----------[ Process Last Lines ]----------

    'process_last_lines' => "Its last lines:\n:lines",

    // ----------[ Process Killed ]----------

    'process_killed' => 'Process :process ":name" was killed, code 137: often it needs more memory than it may use. Read it with processes_read, then give it less to do at once.',

    // ----------[ Process Line ]----------

    'process_line' => 'Your agents waited :minutes min together for a place to run a process: :agents. These hold the places:',
    'process_line.agent' => ':name (:minutes min)',
    'process_line.choices' => 'Is one stuck? Look with processes_read, and stop it with processes_stop. You are told again once the wait has doubled.',
    'process_line.holder' => '- :process ":name" of :agent: :minutes min, processor :processor, last output :output.',
    'process_line.holder_elsewhere' => '- :process ":name" of :agent in another chat: :minutes min, processor :processor.',
    'process_line.last' => ' Last line: :line',

    // ----------[ Process Stop Failed ]----------

    'process_stop_failed' => 'Process :process ":name" could not be stopped. Check whether it still runs, and end it in your shell.',

    // ----------[ Process Waited Ended ]----------

    'process_waited_ended' => 'The process ":name" you wait for has ended. Read it with processes_read: :process.',

    // ----------[ Process Stopped ]----------

    'process_stopped' => 'Process :process ":name" was stopped.',
    'process_stopped.agent_stopped' => 'Process :process ":name" stopped with your turn. Start it again only if you still need it.',
    'process_stopped.by' => 'Process :process ":name" was stopped by :stopper.',
    'process_stopped.container_gone' => 'Process :process ":name" stopped, as its container is gone. Start it again if you still need it.',
    'process_stopped.driver' => 'Process :process ":name" was stopped by the program you run in, not by the journal. Start it again if you still need it.',
    'process_stopped.run_ended' => 'Process :process ":name" stopped, as its run ended. Start it again if you still need it.',
    'process_stopped.together' => ':stopper stopped all your processes: :processes. Start one again only if you still need it.',
    'process_stopped.unanswered' => 'Process :process ":name" was stopped, as you did not answer when asked to check it. Start it again if you still need it, and read it with processes_read when you are asked.',

    // ----------[ Process Unreachable ]----------

    'process_unreachable' => 'The journal cannot see whether process :process ":name" still runs. If it does, end it in your shell.',

    // ----------[ Reacted ]----------

    'reacted' => ':name reacted :reaction to your message :message. A yes to something you asked or offered? Do it. Otherwise go on, or end with just `Done.`, which nobody sees.',

    // ----------[ Read Overview ]----------

    'read_overview' => 'Read your overview with :tool before anything else: run no command and read no file or skill before it. It is routine, so it needs no word to your user.',

    // ----------[ Read Overview Back ]----------

    'read_overview_back' => '{1} One message came here while you ran on another program. Before you answer, read it: call :tool.|[2,*] :count messages came here while you ran on another program. Before you answer, read them: call :tool.',

    // ----------[ Read Overview Before Stop ]----------

    'read_overview_before_stop' => 'Messages came while you ran on another program, and you have not read them. Call :tool, then answer again.',

    // ----------[ Read Overview First ]----------

    'read_overview_first' => 'Read your overview with :tool first, before any command, file or skill. It is routine, so it needs no word to your user.',

    // ----------[ Refused ]----------

    'refused.process_not_running' => 'Pass the id processes_start gave you.',
    'refused.wait_of_native_agent' => 'When you stop, your result goes to the agent that started you. Read the process with processes_read until it ended, then go on.',

    // ----------[ Reply Already Given ]----------

    'reply_already_given' => 'Message :number is already answered: what you just wrote. Send only new things, as a message that replies to nothing or to a newer one.',

    // ----------[ Reply Covered ]----------

    'reply_covered' => 'Your answer also counts for message :number. Never saw it? Read it with messages_read, message :message, and answer it.',

    // ----------[ Reply Dropped ]----------

    'reply_dropped' => 'Message :message already had your answer, so this second one was not sent.',

    // ----------[ Tag Refused Inbox ]----------

    'tag_refused_inbox' => 'Not sent to inbox :inbox, as you may not write there. It is only in your own chat.',

    // ----------[ Tag Refused Message ]----------

    'tag_refused_message' => 'Not sent to inbox :inbox, as it has no such message. It is only in your own chat.',

    // ----------[ Required On ]----------

    'required_on' => ':what on :record',

    // ----------[ Required Answer ]----------

    'required_answer' => 'answer :writer in ":chat"',

    // ----------[ Required Report ]----------

    'required_report' => 'finish the work :writer gave you in ":chat"',

    // ----------[ Required Read ]----------

    'required_read' => 'read :writer’s report in ":chat"',

    // ----------[ Required Read And Answer ]----------

    'required_read_and_answer' => 'read and answer :writer in ":chat"',

    // ----------[ Goal Now ]----------

    'goal_now' => 'Your goal is now: :what (inbox::inbox, message::message). Within :left tool uses.',

    // ----------[ Goal Again ]----------

    'goal_again' => ':what (inbox::inbox, message::message). Within :left tool uses.',

    // ----------[ Goal Now Uncounted ]----------

    'goal_now_uncounted' => 'Your goal is now: :what (inbox::inbox, message::message).',

    // ----------[ Goal Again Uncounted ]----------

    'goal_again_uncounted' => ':what (inbox::inbox, message::message).',

    // ----------[ How Answer ]----------

    'how_answer' => 'Answer with messages_create, repliesToMessage :message, or react.',

    // ----------[ How Report ]----------

    'how_report' => 'Do all of it first. Report only once it is done, with messages_create, repliesToMessage :message.',

    // ----------[ How Read ]----------

    'how_read' => 'Read it with messages_read, message :message.',

    // ----------[ How Read And Answer ]----------

    'how_read_and_answer' => 'Read it with messages_read, then answer with messages_create, repliesToMessage :message.',

    // ----------[ No Answer ]----------

    'no_answer' => ':name ended its turn without answering your message in ":chat" (message::message).',

    // ----------[ Goal Before Stop ]----------

    'goal_before_stop' => ':what before stopping (inbox::inbox, message::message).',

    // ----------[ Goal First ]----------

    'goal_first' => ':what first (inbox::inbox, message::message).',

    // ----------[ Goal Uses Left ]----------

    'goal_uses_left' => '{1} :what within 1 tool use.|[0,*] :what within :count tool uses.',

    // ----------[ Goal Continue ]----------

    'goal_continue' => 'Continue with :name.',

    // ----------[ Goal Now Work ]----------

    'goal_now_work' => "Your goal is now: :name (:record).\n\n:brief",

    // ----------[ Secret In Process ]----------

    'secret_in_process' => 'Run a command with a secret through processes_start, the token in quotes: there the program gets the value.',

    // ----------[ Secret In Started Agent ]----------

    'secret_in_started_agent' => 'This did not run: a subagent of your own program cannot use a secret. Leave it to the agent that started you.',

    // ----------[ Journal Errors ]----------

    'journal_errors' => '{1} The journal recorded a new error. Read it with system_log_index.|[2,*] The journal recorded :count new errors. Read them with system_log_index.',

    // ----------[ Secret Not Filled ]----------

    'secret_not_filled' => 'This did not run: :secrets would not be filled in. Put it in an argument of a program, outside a loop, a subshell, a variable and a here-document. For a file, use printf with the token in quotes.',

    // ----------[ Slow Query Summary ]----------

    'slow_query_summary' => '{1} :count new slow query. Read it with system_log_index.|[2,*] :count new slow queries. Read them with system_log_index.',

    // ----------[ Start As Process ]----------

    'start_as_process' => 'Run a test, check or build with processes_start, in a line of its own: your user can follow it, and you are told when it ends.',

    // ----------[ Started Agent Answer ]----------

    'started_agent_answer' => "Your subagent :name answered; no other comes, so use it or tell it now [inbox=:inbox, message=:message]:\n\n:body",

    // ----------[ Started Agent Copy Anew ]----------

    'started_agent_copy_anew' => 'The copy of :name was cleaned up after its report; it works in a new one and knows so. Its loose files, and what Git ignores, are gone. Does a copy have to stay? Set isKept with agents_update.',

    // ----------[ Started Agent Copy Behind ]----------

    'started_agent_copy_behind' => '{1} The copy of :names misses 1 commit of :base; both changed :files. Have it merge :base.|[2,*] The copy of :names misses :count commits of :base; both changed :files. Have it merge :base.',

    // ----------[ Started Agents Copy Behind ]----------

    'started_agents_copy_behind' => '{1} The copies of :names miss 1 commit of :base; both changed :files. Have them merge :base.|[2,*] The copies of :names miss :count commits of :base; both changed :files. Have them merge :base.',

    // ----------[ Started Agent Question ]----------

    'started_agent_question' => "Your subagent :name asks this and waits. Answer with messages_create, repliesToMessage its id [inbox=:inbox, message=:message]:\n\n:body",

    // ----------[ Started Agent Silent ]----------

    'started_agent_silent' => ':name did nothing for :minutes min on its work in inbox :inbox. Read its chat, then send it on or stop it.',

    // ----------[ Started Agent Stopped Wordless ]----------

    'started_agent_stopped_wordless' => ':name stopped without a word in inbox :inbox. Read its chat, then give it work or clean it up with agents_clean_up.',

    // ----------[ Started Agent Words ]----------

    'started_agent_words' => "{1} Subagent :name, still at work [inbox=:inbox]:\n\n:body|[2,*] Subagent :name, still at work, the last of :count messages [inbox=:inbox]:\n\n:body",

    // ----------[ Tools Changed ]----------

    'tools_changed' => "These tools changed since you loaded them; the description you have is the old one. Go by this:\n:changes",

    // ----------[ Tools Changed More ]----------

    'tools_changed_more' => 'These tools changed since you loaded them, and :count others: :names. Read each with :tool before you use it.',

    // ----------[ Tools Changed Names ]----------

    'tools_changed_names' => 'These tools changed since you loaded them: :names. Read each with :tool before you use it.',

    // ----------[ Stopped Agent ]----------

    'stopped_agent' => ':name (:reason)',
    'stopped_agent.copy' => 'copy needs attention',
    'stopped_agent.copy_unread' => 'copy needs checking',
    'stopped_agent.kept' => 'marked Keep',
    'stopped_agent.loose_files' => 'uncommitted files',
    'stopped_agent.open_children' => 'has subagents still listed',
    'stopped_agent.open_work' => 'open work',
    'stopped_agent.question' => 'waits for your answer',
    'stopped_agent.stopped' => 'work was interrupted',
    'stopped_agent.unmerged_commits' => 'unmerged commits',
    'stopped_agent.unread' => 'unread messages',

    // ----------[ Turn Stopped ]----------

    'turn_stopped' => 'Your turn was stopped. Stop working now and wait for the next message.',

    // ----------[ Unnamed Started Agent Answer ]----------

    'unnamed_started_agent_answer' => "Your subagent answered; no other comes, so use it or tell it now [inbox=:inbox, message=:message]:\n\n:body",

    // ----------[ Unnamed Started Agent Question ]----------

    'unnamed_started_agent_question' => "Your subagent asks this and waits. Answer with messages_create, repliesToMessage its id [inbox=:inbox, message=:message]:\n\n:body",

    // ----------[ Unnamed Started Agent Words ]----------

    'unnamed_started_agent_words' => "{1} Your subagent, still at work [inbox=:inbox]:\n\n:body|[2,*] Your subagent, still at work, the last of :count messages [inbox=:inbox]:\n\n:body",

    // ----------[ Work Stopped ]----------

    'work_stopped' => 'Your last turn was stopped. Leave that work until you are asked for it again.',
];
