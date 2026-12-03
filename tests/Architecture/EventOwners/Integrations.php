<?php

declare(strict_types=1);

use Domain\Integrations\Enums\GithubHandoverStatus;
use Domain\Integrations\Enums\GithubImportStatus;
use Domain\Integrations\Events\GithubHandoverChanged;
use Domain\Integrations\Events\GithubImportChanged;
use Domain\Integrations\Events\IntegrationAccountConnected;
use Domain\Integrations\Events\IntegrationAccountDisconnected;
use Tests\Architecture\Support\EventRole;

/**
 * The events of Integrations with their role and owning transition.
 * EventProducerTest fails on any producer not listed here.
 */
return [
    GithubImportChanged::class => [
        'role' => EventRole::RowFact,
        'owner' => [
            'GithubImport::create', 'GithubImport::startCloning', 'GithubImport::finish', 'GithubImport::fail',
            'GithubImport::cancel', 'GithubImport::recordProgress',
        ],
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new GithubImportChanged('import', GithubImportStatus::Waiting),
    ],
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
        'owner' => ['GithubHandover::create', 'GithubHandover::handOver'],
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new GithubHandoverChanged('handover', GithubHandoverStatus::Waiting),
    ],
];
