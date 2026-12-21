<?php

declare(strict_types=1);

return [
    'dispatched' => 'This work is :task. It is yours: start it with tasks_update, log on it and finish it. :brief',
    'given' => ':from gave you :task. It is yours now: start it with tasks_update when you go on with it, and read its brief with tasks_index and its number.',
    'given_back' => ':task is yours again, as the work of :from is over. Finish it, give it to somebody else or cancel it.',
    'log_before_edit' => 'First write where :task stands with task_logs_create; then this edit goes through.',
    'log_now' => 'You made :count edits without a log line: write where :task stands with task_logs_create.',
    'many_in_testing' => 'You have :count tasks in testing. Test them, and complete those you already saw working.',
    'many_started' => 'You have :count started tasks. Do you forget to close some? Complete those that are done, and move those you built to testing.',
    'moved' => ':from moved :task to :project, so it is open again. Go on with it when you work there.',
    'next_task' => 'Your next task, started for you: :task. :brief',
    'other_projects' => '{1} You have one open task in another project: read it with tasks_index. It was not started, as you do not work there now.|[2,*] You have :count open tasks in other projects: read them with tasks_index. None was started, as you do not work there now.',
    'start_and_log' => 'You made :count edits without a log line: start :task with tasks_update and write where it stands with task_logs_create.',
    'next_open' => 'You still have :named open: start it, or the open task of yours that matters more, instead of stopping. Stop only when you wait for a command, a subagent or the user.',
    'still_started' => 'You still have :named started: log where it stands and close it, or block it with the reason, before you stop.',
    'task' => 'task :number ":title" (task::id)',
    'unknown_project' => '{1} You have one open task whose project the user has not chosen yet, so it was not started: read it with tasks_index, and start it when it is for the project you work in.|[2,*] You have :count open tasks whose project the user has not chosen yet, so none was started: read them with tasks_index, and start one when it is for the project you work in.',
];
