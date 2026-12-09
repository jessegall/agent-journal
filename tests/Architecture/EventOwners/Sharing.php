<?php

declare(strict_types=1);

use App\Sharing\Enums\GatewayEndpointStatus;
use App\Sharing\Enums\GatewayOutcome;
use App\Sharing\Enums\ShareStatus;
use App\Sharing\Events\ShareActivated;
use App\Sharing\Events\ShareCreated;
use App\Sharing\Events\ShareExpired;
use App\Sharing\Events\ShareFailed;
use App\Sharing\Events\ShareGatewayChanged;
use App\Sharing\Events\ShareGatewayDefaultLost;
use App\Sharing\Events\ShareGatewayEndpointFoundHealthy;
use App\Sharing\Events\ShareGatewayEndpointMoved;
use App\Sharing\Events\ShareGatewayLeaseReleased;
use App\Sharing\Events\ShareGatewayMadeDefault;
use App\Sharing\Events\ShareGatewayOperationClaimed;
use App\Sharing\Events\ShareGatewayOperationFinished;
use App\Sharing\Events\ShareInstallationHeld;
use App\Sharing\Events\SharePreviewConsumed;
use App\Sharing\Events\SharePruned;
use App\Sharing\Events\ShareRequested;
use App\Sharing\Events\ShareRetried;
use App\Sharing\Events\ShareRevoked;
use App\Sharing\Events\ShareScopeChanged;
use App\Sharing\Support\ShareFact;
use Carbon\CarbonImmutable;
use Tests\Architecture\Support\EventRole;

/**
 * The events of Sharing with their role, owning transition or the files that send them.
 * Each row fact names its owning transition and a sample; every other event names the files that send it.
 * EventProducerTest fails on any producer not listed here.
 */
return [
    ShareActivated::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Share::activate',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ShareActivated(new ShareFact('share', null, ShareStatus::Active, 1, new DateTimeImmutable('2026-01-01'))),
    ],
    ShareCreated::class => [
        'role' => EventRole::RecordFact,
        'owner' => ['Share::create', 'Share::approveAs'],
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ShareCreated(new ShareFact('share', null, ShareStatus::Pending, 1, new DateTimeImmutable('2026-01-01'))),
    ],
    ShareExpired::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Share::expire',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ShareExpired(new ShareFact('share', null, ShareStatus::Expired, 1, new DateTimeImmutable('2026-01-01'))),
    ],
    ShareFailed::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Share::failActivation',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ShareFailed(new ShareFact('share', null, ShareStatus::Failed, 1, new DateTimeImmutable('2026-01-01'))),
    ],
    ShareGatewayChanged::class => [
        'role' => EventRole::RecordFact,
        'owner' => ['ShareGatewayConfiguration::create', 'ShareGatewayConfiguration::disable'],
        'migrated' => true,
        'returnedBy' => ['changedEvent'],
        'builders' => [],
        'sample' => fn () => new ShareGatewayChanged('configuration', 1, false, new DateTimeImmutable('2026-01-01')),
    ],
    ShareRequested::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Share::create',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ShareRequested(new ShareFact('share', null, ShareStatus::Proposed, 1, new DateTimeImmutable('2026-01-01'))),
    ],
    ShareRevoked::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Share::revoke',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ShareRevoked(new ShareFact('share', null, ShareStatus::Revoked, 1, new DateTimeImmutable('2026-01-01'))),
    ],
    ShareScopeChanged::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Share::advanceScope',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ShareScopeChanged(new ShareFact('share', null, ShareStatus::Active, 1, new DateTimeImmutable('2026-01-01'))),
    ],
    ShareRetried::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Share::retryOpening',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ShareRetried(new ShareFact('share', 'configuration', ShareStatus::Pending, 1, new CarbonImmutable('2026-01-01'))),
    ],
    SharePruned::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Share::countPruned',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new SharePruned('share', new CarbonImmutable('2026-01-01')),
    ],
    ShareGatewayDefaultLost::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ShareGatewayConfiguration::loseDefault',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ShareGatewayDefaultLost('configuration'),
    ],
    ShareGatewayMadeDefault::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ShareGatewayConfiguration::makeDefault',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ShareGatewayMadeDefault('configuration'),
    ],
    ShareGatewayEndpointMoved::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ShareGatewayEndpoint::moveTo',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ShareGatewayEndpointMoved('endpoint', GatewayEndpointStatus::cases()[0]),
    ],
    ShareGatewayEndpointFoundHealthy::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ShareGatewayEndpoint::recordHealthy',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ShareGatewayEndpointFoundHealthy('endpoint'),
    ],
    ShareGatewayOperationClaimed::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ShareGatewayOperation::claimFor',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ShareGatewayOperationClaimed('operation', 'run'),
    ],
    ShareGatewayOperationFinished::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ShareGatewayOperation::finish',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ShareGatewayOperationFinished('operation', GatewayOutcome::cases()[0]),
    ],
    ShareInstallationHeld::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ShareInstallation::pauseFor',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ShareInstallationHeld('installation', 'run'),
    ],
    SharePreviewConsumed::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'SharePreview::consumeFor',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new SharePreviewConsumed('preview'),
    ],
    ShareGatewayLeaseReleased::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ShareGatewayOperation::releaseLease',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ShareGatewayLeaseReleased('operation'),
    ],
];
