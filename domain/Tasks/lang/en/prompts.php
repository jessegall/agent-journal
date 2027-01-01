<?php

declare(strict_types=1);

return [
    // ----------[ Go On With ]----------

    'go_on_with' => 'Go on with :task.',

    // ----------[ Handed ]----------

    'handed' => 'You are free, so this task is yours and started: :task. Read it with task_overview.',

    // ----------[ Opened ]----------

    'opened' => 'Your task opened again: :task. Go on with it.',

    // ----------[ Blocked Unopened ]----------

    'blocked_unopened' => ':name blocked task :number and nothing opens it. Read why with task_overview, then open it or name what it waits for.',

    // ----------[ Dispatched ]----------

    'dispatched' => 'This work is :task. It is yours: read it with task_overview, start it with tasks_update, log on it and finish it.',

    // ----------[ Free Open ]----------

    'free_open' => ':named has no assignee: start it in place of stopping. Stop only when you wait for a command, a subagent or the user.',

    // ----------[ Given ]----------

    'given' => '{1} :from gave you :task. Read it with task_overview and start it with tasks_update.|[2,*] :from gave you :count tasks, :task first. Read each with task_overview, start it with tasks_update, and do them all without asking for more.',

    // ----------[ Given Back ]----------

    'given_back' => ':task is yours again, as the work of :from is over. Finish it, give it to somebody else or cancel it.',

    // ----------[ Left To Choice ]----------

    'left_to_choice' => '{1} One open task starts only when you choose: see tasks_index. Of a plan not approved? Ask your user first.|[2,*] :count open tasks start only when you choose: see tasks_index. Of a plan not approved? Ask your user first.',

    // ----------[ Log Before Edit ]----------

    'log_before_edit' => 'First write where :task stands with task_logs_create; then this edit goes through.',

    // ----------[ Log Now ]----------

    'log_now' => ':count edits without a log line: write where :task stands with task_logs_create.',

    // ----------[ Many In Testing ]----------

    'many_in_testing' => 'You have :count tasks in testing: test them, and complete those you already saw working.',

    // ----------[ Many Started ]----------

    'many_started' => 'You have :count started tasks: complete those that are done, and move those you built to testing.',

    // ----------[ Model Question ]----------

    'model_question' => 'This task is :word (:complexity of 5) and :holder runs on :model. :others do this too. Still :holder? Say why.',

    // ----------[ Model Question Many ]----------

    'model_question_many' => 'Tasks :numbers are simpler than :models is for. :others do them too. Still give them all? Say why.',

    // ----------[ Model Question New ]----------

    'model_question_new' => 'This task is :word (:complexity of 5) and you chose :model. :others do this too. Still :model? Say why.',

    // ----------[ Moved ]----------

    'moved' => ':from moved :task to :project, so it is open again. Go on with it when you work there.',

    // ----------[ Next Task ]----------

    'next_task' => 'Your next task, started for you: :task. Read it with task_overview within :left tool uses.',

    // ----------[ No Complexity ]----------

    'no_complexity' => '{1} Task :numbers has no complexity: give it one.|[2,*] Tasks :numbers have no complexity: give them one.',

    // ----------[ Read First ]----------

    'read_first' => 'Read your task with task_overview before you go on: :task.',

    // ----------[ Read Uses Left ]----------

    'read_uses_left' => 'Your task still waits to be read with task_overview, :task: :left tool uses left.',

    // ----------[ Other Projects ]----------

    'other_projects' => '{1} One open task is in another project, so it was not started: see tasks_index.|[2,*] :count open tasks are in other projects, so none was started: see tasks_index.',

    // ----------[ Start And Log ]----------

    'start_and_log' => ':count edits without a log line: start :task with tasks_update and write where it stands with task_logs_create.',

    // ----------[ Next Open ]----------

    'next_open' => 'You still have :named open: start it, or the open task of yours that matters more. Stop only when you wait for a command, a subagent or the user.',

    // ----------[ Still Started ]----------

    'still_started' => ':named is still started. Done? Close it. Waiting for a command or an answer? Block it with process: or message: in waitsFor, or call processes_await.',

    // ----------[ Still Testing ]----------

    'still_testing' => ':named is still in testing. Check what works, then use tasks_update to complete it with an outcome. If somebody else must check it, ask once and block the task on that answer.',

    // ----------[ Goal Task ]----------

    'goal_task' => 'task :number :title (task::id)',

    // ----------[ Task ]----------

    'task' => 'task :number ":title" (task::id)',

    // ----------[ Task From ]----------

    'task_from' => ':task, the next one of :source',

    // ----------[ Unknown Project ]----------

    'unknown_project' => '{1} One open task has no project chosen yet: see tasks_index, and start it if it is for this project.|[2,*] :count open tasks have no project chosen yet: see tasks_index, and start one if it is for this project.',

    // ----------[ Refused ]----------

    'refused.held_by_another' => 'You can read it. To work on it, ask :holder to give it to you with tasks_assign.',
    'refused.project_gone' => 'Find the id of a project with projects_index, or give none.',
    'refused.receiver_gone' => 'Find the id of an agent with agents_index.',

    // ----------[ Task Given To You ]----------

    'task_given_to_you' => 'you were given a task',

    // ----------[ Your Task Completed ]----------

    'your_task_completed' => 'your task was completed',
];
