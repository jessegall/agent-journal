<?php

declare(strict_types=1);

use App\Actors\ActorReference;
use Domain\Problems\Enums\ProblemTransitionType;
use Domain\Problems\Events\ProblemChanged;
use Domain\Problems\Events\ProblemHandoffRead;
use Domain\Problems\Events\ProblemPreferencesChanged;
use Tests\Architecture\Support\EventRole;

/**
 * The events of problems with their role, owning transition or the files that send them.
 * Each row fact names its owning transition and a sample; every other event names the files that send it.
 * EventProducerTest fails on any producer not listed here.
 */
return [
    ProblemChanged::class => [
        'role' => EventRole::RecordFact,
        'owner' => ['Problem::create', 'Problem::saveChange'],
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ProblemChanged('01JPROBLEM0000000000000000', ProblemTransitionType::New, 'A problem'),
    ],
    ProblemPreferencesChanged::class => [
        'role' => EventRole::RecordFact,
        'owner' => ['ProblemIgnore::create', 'ProblemIgnore::accept', 'ProblemIgnore::remove'],
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ProblemPreferencesChanged(ActorReference::forUser('01JOWNER000000000000000000')),
    ],
    ProblemHandoffRead::class => [
        'role' => EventRole::Request,
        'migrated' => false,
        'builders' => [
            'domain/Problems/src/Listeners/NotifyProblemHandoffRead.php',
        ],
    ],
];
