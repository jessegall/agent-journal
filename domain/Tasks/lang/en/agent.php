<?php

declare(strict_types=1);

// The texts the Tasks domain puts in an agent's context.
return [
    'working_on' => 'Work on task {task}, run {run}',
    'unfinished' => 'Task {task} still needs work: finish it or record why it is blocked',
    'log_due' => 'Log on task {task} where it stands now, with tasks_log, before other work',
    'start_ready' => 'Task {task}, whose start was refused, waits on nothing now: start it if you still mean to',
];
