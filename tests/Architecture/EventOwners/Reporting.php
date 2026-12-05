<?php

declare(strict_types=1);

use Domain\Reporting\Events\ReporterRunFiled;
use Tests\Architecture\Support\EventRole;

/**
 * The events of Reporting with their role, owning transition or the files that send them.
 * Each row fact names its owning transition and a sample; every other event names the files that send it.
 * EventProducerTest fails on any producer not listed here.
 */
return [
    ReporterRunFiled::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ReporterRun::fileReport',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ReporterRunFiled('run', 'report'),
    ],
];
