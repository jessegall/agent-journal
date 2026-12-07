<?php

declare(strict_types=1);

use App\Assignments\Events\AssignmentsChanged;
use App\Assignments\Events\AssignmentsEnded;
use Tests\Architecture\Support\EventRole;

/**
 * The events of Assignments with their role, owning transition or the files that send them.
 * Each row fact names its owning transition and a sample; every other event names the files that send it.
 * EventProducerTest fails on any producer not listed here.
 */
return [
    AssignmentsEnded::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'AssignmentRecord::end',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new AssignmentsEnded(['assignment']),
    ],
    AssignmentsChanged::class => [
        'role' => EventRole::CommandFact,
        'migrated' => false,
        'builders' => [
            'app/Agents/Commands/RetireAgent/RetireAgentHandler.php',
        ],
    ],
];
