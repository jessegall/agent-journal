<?php

declare(strict_types=1);

use App\Actors\ActorReference;
use Domain\Plans\Enums\PlanReviewStatus;
use Domain\Plans\Events\PhaseProgressRecorded;
use Domain\Plans\Events\PhaseRevisionAdvanced;
use Domain\Plans\Events\PlanCancelled;
use Domain\Plans\Events\PlanDescribed;
use Domain\Plans\Events\PlanFinished;
use Domain\Plans\Events\PlanProgressChanged;
use Domain\Plans\Events\PlanReviewCancelled;
use Domain\Plans\Events\PlanReviewDecided;
use Domain\Plans\Events\PlanReviewEditionApproved;
use Domain\Plans\Events\PlanReviewEditionCancelled;
use Domain\Plans\Events\PlanReviewEditionChangesRequested;
use Domain\Plans\Events\PlanReviewEditionOutdated;
use Domain\Plans\Events\PlanReviewRequested;
use Domain\Plans\Events\PlanStarted;
use Domain\Plans\Events\PlanWorkAccepted;
use Tests\Architecture\Support\EventRole;

/**
 * The events of Plans with their role, owning transition or the files that send them.
 * Each row fact names its owning transition and a sample; every other event names the files that send it.
 * EventProducerTest fails on any producer not listed here.
 */
return [
    PlanWorkAccepted::class => [
        'role' => EventRole::Request,
        'migrated' => false,
        'producers' => [
            'domain/Plans/src/Commands/ActivatePlanWork/ActivatePlanWorkHandler.php',
        ],
    ],
    PlanCancelled::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Plan::cancel',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new PlanCancelled('plan', ActorReference::forUser('user')),
    ],
    PlanFinished::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Plan::finish',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new PlanFinished('plan', ActorReference::forUser('user')),
    ],
    PlanProgressChanged::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Plan::recordProgress',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new PlanProgressChanged('plan', 1, 0, 2, 1),
    ],
    PlanReviewDecided::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Plan::settleReview',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new PlanReviewDecided('plan', 'edition', PlanReviewStatus::Approved),
    ],
    PlanReviewRequested::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Plan::openReview',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new PlanReviewRequested('plan', 'edition', [ActorReference::system()], 7),
    ],
    PlanReviewCancelled::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Plan::cancelReview',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new PlanReviewCancelled('plan', 'edition'),
    ],
    PlanStarted::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Plan::startOnce',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new PlanStarted('plan', ActorReference::forUser('user')),
    ],
    PlanDescribed::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Plan::describe',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new PlanDescribed('plan', 1),
    ],
    PhaseRevisionAdvanced::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Phase::advanceRevision',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new PhaseRevisionAdvanced('plan', 'phase'),
    ],
    PhaseProgressRecorded::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Phase::recordProgress',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new PhaseProgressRecorded('plan', 'phase'),
    ],
    PlanReviewEditionCancelled::class => [
        'role' => EventRole::RowFact,
        'owner' => 'PlanReviewEdition::cancelEdition',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new PlanReviewEditionCancelled('plan', 'edition'),
    ],
    PlanReviewEditionApproved::class => [
        'role' => EventRole::RowFact,
        'owner' => 'PlanReviewEdition::approve',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new PlanReviewEditionApproved('plan', 'edition'),
    ],
    PlanReviewEditionChangesRequested::class => [
        'role' => EventRole::RowFact,
        'owner' => 'PlanReviewEdition::requestChanges',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new PlanReviewEditionChangesRequested('plan', 'edition'),
    ],
    PlanReviewEditionOutdated::class => [
        'role' => EventRole::RowFact,
        'owner' => 'PlanReviewEdition::markHistorical',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new PlanReviewEditionOutdated('plan', 'edition'),
    ],
];
