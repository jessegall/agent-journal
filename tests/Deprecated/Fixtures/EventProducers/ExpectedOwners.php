<?php

declare(strict_types=1);

use Tests\Architecture\Support\EventRole;
use Tests\Fixtures\EventProducers\Events\FixtureChanged;
use Tests\Fixtures\EventProducers\Events\FixtureFinished;
use Tests\Fixtures\EventProducers\Events\FixtureHeld;
use Tests\Fixtures\EventProducers\Models\FixtureTask;

/**
 * The events of the fixtures with their role, owning transition or the files that send them.
 */
return [
    FixtureFinished::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'FixtureTask::finish',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new FixtureFinished('task'),
    ],
    FixtureHeld::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'FixtureTask::hold',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new FixtureHeld(new FixtureTask()),
    ],
    FixtureChanged::class => [
        'role' => EventRole::CommandFact,
        'migrated' => false,
        'builders' => ['tests/Deprecated/Fixtures/EventProducers/Senders/Forwarder.php'],
    ],
];
