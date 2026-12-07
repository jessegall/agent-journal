<?php

declare(strict_types=1);

use App\Actors\ActorReference;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Enums\TaskDependencyChange;
use Domain\Tasks\Events\StartWaitRecorded;
use Domain\Tasks\Events\StartWaitReviewed;
use Domain\Tasks\Events\TaskBlocked;
use Domain\Tasks\Events\TaskCancelled;
use Domain\Tasks\Events\TaskCheckRecorded;
use Domain\Tasks\Events\TaskDescribed;
use Domain\Tasks\Events\TaskFinished;
use Domain\Tasks\Events\TaskFocusChanged;
use Domain\Tasks\Events\TaskHeld;
use Domain\Tasks\Events\TaskLogged;
use Domain\Tasks\Events\TaskRunEnded;
use Domain\Tasks\Events\TaskRunResumeRequested;
use Domain\Tasks\Events\TaskStartCommitted;
use Domain\Tasks\Events\TaskStarted;
use Domain\Tasks\Events\TaskDependencyChanged;
use Domain\Tasks\Events\TaskWorkAccepted;
use Tests\Architecture\Support\EventRole;

/**
 * The events of Tasks with their role, owning transition or the files that send them.
 * Each row fact names its owning transition and a sample; every other event names the files that send it.
 * EventProducerTest fails on any producer not listed here.
 */
return [
    TaskFocusChanged::class => [
        'role' => EventRole::Request,
        'migrated' => false,
        'builders' => [
            'domain/Tasks/src/Commands/FocusTask/FocusTaskHandler.php',
        ],
    ],
    TaskWorkAccepted::class => [
        'role' => EventRole::Request,
        'migrated' => false,
        'builders' => [
            'domain/Tasks/src/Commands/StartTask/StartTaskHandler.php',
        ],
    ],
    TaskRunResumeRequested::class => [
        'role' => EventRole::Request,
        'migrated' => false,
        'builders' => [
            'domain/Tasks/src/Commands/ResumeTaskRun/ResumeTaskRunHandler.php',
        ],
    ],
    TaskHeld::class => [
        'role' => EventRole::CommandFact,
        'migrated' => false,
        'builders' => [
            'domain/Tasks/src/Commands/ResumeTaskRun/ResumeTaskRunHandler.php',
            'domain/Tasks/src/Commands/StartTask/StartTaskHandler.php',
        ],
    ],
    TaskBlocked::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Task::block',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new TaskBlocked('task', TaskStatus::Started, 'entry'),
    ],
    TaskCancelled::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Task::cancel',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new TaskCancelled('task', TaskStatus::Open, 'entry'),
    ],
    TaskCheckRecorded::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'TaskCheck::bind',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new TaskCheckRecorded('task', 'check'),
    ],
    TaskFinished::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Task::finish',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new TaskFinished('task', TaskStatus::Started, 'entry'),
    ],
    TaskLogged::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'TaskLogEntry::create',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new TaskLogged('task', 'entry'),
    ],
    TaskStartCommitted::class => [
        'role' => EventRole::Projection,
        'migrated' => false,
        'builders' => [
            'domain/Tasks/src/Listeners/AnnounceTaskStart.php',
        ],
    ],
    StartWaitRecorded::class => [
        'role' => EventRole::RecordFact,
        'owner' => ['TaskStartWait::create'],
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new StartWaitRecorded('wait', 'task', 7, ActorReference::fromStored('agent', 'agent'), ['prerequisite']),
    ],
    StartWaitReviewed::class => [
        'role' => EventRole::RecordFact,
        'owner' => ['TaskStartWait::review', 'TaskStartWait::endWith'],
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new StartWaitReviewed('wait', 'task', ActorReference::fromStored('agent', 'agent'), 1, [], false),
    ],
    TaskDependencyChanged::class => [
        'role' => EventRole::RecordFact,
        'owner' => ['TaskDependency::create', 'TaskDependency::skipWait', 'TaskDependency::remove'],
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new TaskDependencyChanged('wait', 'dependent', 'prerequisite', TaskDependencyChange::Added),
    ],
    TaskStarted::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Task::start',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new TaskStarted('task', ActorReference::system(), TaskStatus::Open, 'entry'),
    ],
    TaskDescribed::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Task::describe',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new TaskDescribed('task'),
    ],
    TaskRunEnded::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'TaskRun::finish',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new TaskRunEnded('run', 'task'),
    ],
];
