<?php

declare(strict_types=1);

use App\Events\Connections\EnvironmentOpened;
use App\Events\Connections\ProjectAccessChangeRequested;
use App\Events\Connections\ProjectChangeRequested;
use App\Events\Connections\ProjectCreated;
use App\Events\Connections\ProjectFolderFailed;
use App\Events\Connections\ProjectFolderPreparationStarted;
use App\Events\Connections\ProjectFolderPrepared;
use App\Events\Connections\ProjectFolderRemoved;
use App\Events\Connections\ProjectRemovalRequested;
use App\Events\Connections\ProjectWorktreeChanged;
use App\Projects\Enums\ProjectWorktreeStatus;
use Tests\Architecture\Support\EventRole;

/**
 * The events of Connections with their role, owning transition or the files that send them.
 * Each row fact names its owning transition and a sample; every other event names the files that send it.
 * EventProducerTest fails on any producer not listed here.
 */
return [
    EnvironmentOpened::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Environment::create',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new EnvironmentOpened('environment', 'project', new DateTimeImmutable('2026-01-01')),
    ],
    ProjectCreated::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Project::create',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ProjectCreated('project', new DateTimeImmutable('2026-01-01')),
    ],
    ProjectFolderPrepared::class => [
        'role' => EventRole::RowFact,
        'owner' => 'ProjectFolder::verify',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ProjectFolderPrepared('project', new DateTimeImmutable('2026-01-01')),
    ],
    ProjectChangeRequested::class => [
        'role' => EventRole::Request,
        'migrated' => false,
        'producers' => [
            'app/Projects/ProjectService.php',
        ],
    ],
    ProjectRemovalRequested::class => [
        'role' => EventRole::Request,
        'migrated' => false,
        'producers' => [
        ],
    ],
    ProjectAccessChangeRequested::class => [
        'role' => EventRole::Request,
        'migrated' => false,
        'producers' => [
        ],
    ],
    ProjectFolderRemoved::class => [
        'role' => EventRole::RowFact,
        'owner' => 'ProjectFolder::remove',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ProjectFolderRemoved('project', new DateTimeImmutable('2026-01-01')),
    ],
    ProjectFolderPreparationStarted::class => [
        'role' => EventRole::RowFact,
        'owner' => 'ProjectFolder::prepareAgainFrom',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ProjectFolderPreparationStarted('project', new DateTimeImmutable('2026-01-01')),
    ],
    ProjectFolderFailed::class => [
        'role' => EventRole::RowFact,
        'owner' => 'ProjectFolder::fail',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ProjectFolderFailed('project', new DateTimeImmutable('2026-01-01')),
    ],
    ProjectWorktreeChanged::class => [
        'role' => EventRole::RowFact,
        'owner' => 'ProjectWorktree::raiseChanged',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ProjectWorktreeChanged(
            'project',
            'worktree',
            ProjectWorktreeStatus::Ready,
            new DateTimeImmutable('2026-01-01'),
        ),
    ],
];
