<?php

declare(strict_types=1);

use App\Records\Events\SettingsRevised;
use App\Settings\Events\SettingsChanged;
use Tests\Architecture\Support\EventRole;

/**
 * The events of Settings with their role, owning transition or the files that send them.
 * Each row fact names its owning transition and a sample; every other event names the files that send it.
 * EventProducerTest fails on any producer not listed here.
 */
return [
    SettingsChanged::class => [
        'role' => EventRole::CommandFact,
        'migrated' => false,
        'builders' => [
            'app/Settings/Commands/ReviseSettings/ReviseSettingsHandler.php',
        ],
    ],
    SettingsRevised::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'SettingsRecord::revise',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new SettingsRevised('settings'),
    ],
];
