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
        'role' => EventRole::RecordFact,
        'owner' => [
            'GithubImport::create', 'GithubImport::startCloning', 'GithubImport::finish', 'GithubImport::fail',
            'GithubImport::cancel', 'GithubImport::recordProgress', 'GithubImport::followClone',
        ],
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new GithubImportChanged('import', GithubImportStatus::Waiting),
    ],
    IntegrationAccountConnected::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'IntegrationAccount::hold',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new IntegrationAccountConnected('account'),
    ],
    IntegrationAccountDisconnected::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'IntegrationAccount::disconnect',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new IntegrationAccountDisconnected('account'),
    ],
    GithubHandoverChanged::class => [
        'role' => EventRole::RecordFact,
        'owner' => ['GithubHandover::create', 'GithubHandover::handOver'],
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new GithubHandoverChanged('handover', GithubHandoverStatus::Waiting),
    ],
];
