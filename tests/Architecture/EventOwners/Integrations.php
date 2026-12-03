<?php

declare(strict_types=1);

use Domain\Integrations\Enums\GithubHandoverStatus;
use Domain\Integrations\Events\GithubHandoverChanged;
use Domain\Integrations\Events\IntegrationAccountConnected;
use Domain\Integrations\Events\IntegrationAccountDisconnected;
use Tests\Architecture\Support\EventRole;

/**
 * The events of Integrations with their role and owning transition.
 * EventProducerTest fails on any producer not listed here.
 */
return [
    IntegrationAccountConnected::class => [
        'role' => EventRole::RowFact,
        'owner' => 'IntegrationAccount::hold',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new IntegrationAccountConnected('account'),
    ],
    IntegrationAccountDisconnected::class => [
        'role' => EventRole::RowFact,
        'owner' => 'IntegrationAccount::disconnect',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new IntegrationAccountDisconnected('account'),
    ],
    GithubHandoverChanged::class => [
        'role' => EventRole::RowFact,
        'owner' => ['GithubHandover::issue', 'GithubHandover::handOver'],
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new GithubHandoverChanged('handover', GithubHandoverStatus::Waiting),
    ],
];
