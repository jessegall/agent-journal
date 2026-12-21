<?php

declare(strict_types=1);

return [
    'classify_command' => 'The journal could not classify the command `:text`. Classify it with :tool (the command as shown here and every action it takes) within your next :limit tool uses.',
    'classify_commands_first' => 'Classify these shell commands with :tool first, each as shown: :commands.',
    'command_ended' => 'The command you waited for, :title (:command), ended with exit code :exit_code. Read its output and carry on.',
    'instructions_changed' => 'Your instructions in the journal changed. Read them again with :tool.',
    'message_at_a_stop' => 'A new message came in. Work on it before you stop. The user gets what you just wrote, so do not repeat it.',
    'message_waiting' => 'A message is waiting for you in the journal. Read your messages with the journal\'s tool and answer them.',
    'message_while_working' => 'A new message came in while you work. Take it into account from here on and cover it in your reply.',
    'new_message' => "A new message came in:\n\n:message\n\nAnswer it here: your answer is sent to whoever wrote it.",
    'news_waiting' => 'The journal has news for you, which comes with this line. Go on with it.',
    'no_waiting' => 'Do not wait in the shell. A process you started with processes_start tells you when it ends: go on with other work, or end your turn and you are started again.',
    'process_ended' => 'Your process ":name" ended with code :code. Read what it printed with processes_read, process :process.',
    'process_stopped' => 'Your process ":name" (:process) was stopped.',
    'reacted' => ':name reacted :reaction to your message :message.',
    'read_overview' => 'Read your overview with :tool before anything else: it holds what you need to go on.',
    'read_overview_first' => 'Read your overview with :tool first.',
    'reply_before_stop' => 'Message :number of the user still has no answer from you. Before you stop, answer it with messages_create, with :message as repliesToMessage. When what you just wrote already answers it, do not repeat it: give the message a reaction with message_reactions_add. One answer to the newest message also covers those before it.',
    'reply_dropped' => 'You had already replied to message :message, so the answer you gave with the reply command was not sent. A message has one reply.',
    'reply_first' => 'Message :number of the user still has no answer from you. Answer it with messages_create, with :message as repliesToMessage, and then go on with your work. When it needs no words, a reaction with message_reactions_add is an answer too. One answer to the newest message also covers those before it.',
    'reply_uses_left' => 'Message :number still waits for your answer: :left of :limit tool uses left. Its id is :message.',
    'reply_within' => 'Answer message :number with messages_create, with :message as repliesToMessage, within your next :limit tool uses, and then go on with your work. When it needs no words, a reaction with message_reactions_add is an answer too. Reading and the journal\'s own tools do not count. One answer to the newest message also covers those before it.',
    'secret_in_process' => 'Run a command with a secret through processes_start, the token in quotes: there the program gets the value.',
    'start_as_process' => 'Run a test, a check or a build with processes_start, in a line of its own, so the user can follow it. It tells you when it ends.',
    'subagent_answer' => "Your subagent :name answered in its inbox [inbox=:inbox, message=:message]:\n\n:body",
    'subagent_brief' => 'You work as a subagent for the agent that started you. Your work is in inbox :inbox, its newest part in message :message. When it is done, answer there with what you found or changed.',
    'turn_stopped' => 'Your turn was stopped. Stop working now and wait for the next message.',
    'unnamed_subagent_answer' => "Your subagent answered in its inbox [inbox=:inbox, message=:message]:\n\n:body",
];
