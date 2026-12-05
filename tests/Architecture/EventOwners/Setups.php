<?php

declare(strict_types=1);

use App\Setups\Events\SetupChanged;
use Tests\Architecture\Support\EventRole;

/**
 * The events of Setups with their role, owning transition or the files that send them.
 * Each row fact names its owning transition and a sample; every other event names the files that send it.
 * EventProducerTest fails on any producer not listed here.
 */
return [
    SetupChanged::class => [
        'role' => EventRole::RecordFact,
        'owner' => [
            'SetupRun::create',
            'SetupRun::open',
            'SetupRun::enter',
            'SetupRun::waitOn',
            'SetupRun::dismiss',
            'SetupRun::restart',
            'SetupRun::complete',
        ],
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new SetupChanged('run', 1),
    ],
];
