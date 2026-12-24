<?php

declare(strict_types=1);

return [
    'dispatched' => 'This work is :task. It is yours: read it with task_overview, start it with tasks_update, log on it and finish it.',
    'given' => ':from gave you :task. It is yours now: start it with tasks_update when you go on with it, and read it with task_overview.',
    'given_back' => ':task is yours again, as the work of :from is over. Finish it, give it to somebody else or cancel it.',
    'left_to_choice' => '{1} One open task left a plan that was not approved, so it was not started: ask your user before you start it, see tasks_index.|[2,*] :count open tasks left a plan that was not approved, so none was started: ask your user before you start one, see tasks_index.',
    'log_before_edit' => 'First write where :task stands with task_logs_create; then this edit goes through.',
    'subagent_log_before_edit' => 'Log where your task stands with task_logs_create; then this edit goes through.',
    'subagent_log_now' => 'You made :count edits without a log: write where your task stands with task_logs_create.',
    'log_now' => 'You made :count edits without a log line: write where :task stands with task_logs_create.',
    'many_in_testing' => 'You have :count tasks in testing. Test them, and complete those you already saw working.',
    'many_started' => 'You have :count started tasks. Do you forget to close some? Complete those that are done, and move those you built to testing.',
    'moved' => ':from moved :task to :project, so it is open again. Go on with it when you work there.',
    'next_task' => 'Your next task, started for you: :task. Read it with task_overview within :left tool uses.',
    'read_first' => 'Read your task with task_overview before you go on: :task.',
    'read_uses_left' => 'Your task still waits to be read with task_overview, :task: :left tool uses left.',
    'other_projects' => '{1} One open task is in another project, so it was not started: see tasks_index.|[2,*] :count open tasks are in other projects, so none was started: see tasks_index.',
    'start_and_log' => 'You made :count edits without a log line: start :task with tasks_update and write where it stands with task_logs_create.',
    'next_open' => 'You still have :named open: start it, or the open task of yours that matters more, instead of stopping. Stop only when you wait for a command, a subagent or the user.',
    'still_started' => 'You still have :named started: log where it stands and close it, or block it with the reason, before you stop.',
    'task' => 'task :number ":title" (task::id)',
    'unknown_project' => '{1} One open task has no project chosen yet: see tasks_index, and start it if it is for this project.|[2,*] :count open tasks have no project chosen yet: see tasks_index, and start one if it is for this project.',

    // ----------[ Refused ]----------

    'refused.held_by_another' => 'You can read it. To work on it, ask :holder to give it to you with tasks_assign.',
    'refused.project_gone' => 'Find the id of a project with projects_index, or give none.',
    'refused.receiver_gone' => 'Find the id of an agent with agents_index.',
];
