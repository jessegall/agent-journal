<?php

declare(strict_types=1);

use App\Projects\Enums\ProjectExportAttemptStatus;
use App\Projects\Enums\ProjectWorktreeStatus;
use App\Projects\Events\HostMachineFolderConnected;
use App\Projects\Events\HostMachineFolderRemoved;
use App\Projects\Events\ProjectCreated;
use App\Projects\Events\ProjectExportAttemptChanged;
use App\Projects\Events\ProjectFolderFailed;
use App\Projects\Events\ProjectFolderPreparationStarted;
use App\Projects\Events\ProjectFolderPrepared;
use App\Projects\Events\ProjectFolderRemoved;
use App\Projects\Events\ProjectRemovalRequested;
use App\Projects\Events\ProjectWorktreeChanged;
use Carbon\CarbonImmutable;
use Tests\Architecture\Support\EventRole;

/**
 * The events of Connections with their role, owning transition or the files that send them.
 * Each row fact names its owning transition and a sample; every other event names the files that send it.
 * EventProducerTest fails on any producer not listed here.
 */
return [
    HostMachineFolderConnected::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'HostMachineFolder::create',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new HostMachineFolderConnected('folder', 'project', CarbonImmutable::now()),
    ],
    HostMachineFolderRemoved::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'HostMachineFolder::remove',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new HostMachineFolderRemoved('folder', 'project', CarbonImmutable::now()),
    ],
    ProjectExportAttemptChanged::class => [
        'role' => EventRole::RecordFact,
        'owner' => [
            'ProjectExportAttempt::create',
            'ProjectExportAttempt::recordPath',
            'ProjectExportAttempt::confirm',
            'ProjectExportAttempt::confirmLink',
            'ProjectExportAttempt::cancel',
        ],
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ProjectExportAttemptChanged('attempt', ProjectExportAttemptStatus::Waiting),
    ],
    ProjectCreated::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Project::create',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ProjectCreated('project', new DateTimeImmutable('2026-01-01')),
    ],
    ProjectFolderPrepared::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ProjectFolder::verify',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ProjectFolderPrepared('project', new DateTimeImmutable('2026-01-01')),
    ],
    ProjectRemovalRequested::class => [
        'role' => EventRole::Request,
        'migrated' => false,
        'builders' => [
            'app/Projects/Commands/RequestProjectRemoval/RequestProjectRemovalHandler.php',
        ],
    ],
    ProjectFolderRemoved::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ProjectFolder::remove',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ProjectFolderRemoved('project', new DateTimeImmutable('2026-01-01')),
    ],
    ProjectFolderPreparationStarted::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ProjectFolder::prepareAgainFrom',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ProjectFolderPreparationStarted('project', new DateTimeImmutable('2026-01-01')),
    ],
    ProjectFolderFailed::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ProjectFolder::fail',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ProjectFolderFailed('project', new DateTimeImmutable('2026-01-01')),
    ],
    ProjectWorktreeChanged::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ProjectWorktree::raiseChanged',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ProjectWorktreeChanged(
            'project',
            'worktree',
            ProjectWorktreeStatus::Ready,
            new DateTimeImmutable('2026-01-01'),
        ),
    ],
];
