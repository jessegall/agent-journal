<?php

declare(strict_types=1);

return [
    'dispatched' => 'This work is :task. It is yours: start it with tasks_update, log on it and finish it. :brief',
    'given' => ':from gave you :task. It is yours now: start it with tasks_update when you go on with it, and read its brief with tasks_index and its number.',
    'given_back' => ':task is yours again, as the work of :from is over. Finish it, give it to somebody else or cancel it.',
    'log_before_edit' => 'First write where :task stands with task_logs_create; then this edit goes through.',
    'log_now' => 'You made :count edits without a log line: write where :task stands with task_logs_create.',
    'next_task' => 'Your next task, started for you: :task. :brief',
    'still_started' => 'You still have :named started: log where it stands and close it, or block it with the reason, before you stop.',
    'task' => 'task :number ":title" (task::id)',
];
