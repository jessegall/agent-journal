<?php

declare(strict_types=1);

return [
    'classify_commands' => 'Classify with :tool within :limit tool uses, each as shown and with every action it takes: :commands',
    'classify_commands_first' => 'Classify these shell commands with :tool first, each as shown: :commands.',
    'command_ended' => 'The command you waited for, :title (:command), ended with code :exit_code. Read its output and go on.',
    'instructions_changed' => 'Your instructions in the journal changed. Read them again with :tool.',
    'message_at_a_stop' => 'A new message came in; work on it before you stop. What you just wrote was sent, so do not repeat it.',
    'message_waiting' => 'A message waits for you in the journal and comes with this line. Answer it.',
    'message_while_working' => 'A new message came in; take it into account from here on.',
    'new_message' => "New message:\n\n:message",
    'news_waiting' => 'The journal has news for you, which comes with this line. Go on with it.',
    'no_waiting' => 'Do not wait in the shell. A process you started with processes_start tells you when it ends: go on with other work, or end your turn and you are started again.',
    'process_ended' => 'Your process ":name" ended with code :code. Read what it printed with processes_read, process :process.',
    'process_stopped' => 'Your process ":name" (:process) was stopped.',
    'reacted' => ':name reacted :reaction to your message :message. Does it say yes to something you asked or offered? Do that. Otherwise it needs no answer: go on, or end with a few words to :name.',
    'read_overview' => 'Read your overview with :tool before anything else: it holds what you need to go on.',
    'read_overview_first' => 'Read your overview with :tool first.',
    'outside_own_folder' => 'Refused: :paths lies outside your own folder :folder. Search and read only inside it, with paths in it.',
    'report_before_stop' => 'Report to your parent first: answer message :message in inbox :inbox with messages_create, with what you found or changed. Then stop.',
    'reply_before_stop' => 'Message :number has no answer yet. Answer it with messages_create, repliesToMessage :message; when what you just wrote answers it, a reaction is enough. Then stop without a word about it.',
    'reply_dropped' => 'You had already answered message :message, so this second answer was not sent.',
    'reply_first' => 'First answer message :number: messages_create, repliesToMessage :message, or a reaction.',
    'reply_uses_left' => 'Message :number still waits: :left tool uses left to answer it.',
    'reply_within' => 'Answer message :number within :limit tool uses: messages_create, repliesToMessage :message, or a reaction.',
    'secret_in_process' => 'Run a command with a secret through processes_start, the token in quotes: there the program gets the value.',
    'start_as_process' => 'Run a test, a check or a build with processes_start, in a line of its own, so the user can follow it. It tells you when it ends.',
    'subagent_answer' => "This is the answer of your subagent :name; no other comes, so use it or tell it now [inbox=:inbox, message=:message]:\n\n:body",
    'subagent_brief' => 'You work as a subagent. Your work is in inbox :inbox, its newest part in message :message. When it is done, answer there with what you found or changed.',
    'turn_stopped' => 'Your turn was stopped. Stop working now and wait for the next message.',
    'unnamed_subagent_answer' => "This is the answer of your subagent; no other comes, so use it or tell it now [inbox=:inbox, message=:message]:\n\n:body",
];
