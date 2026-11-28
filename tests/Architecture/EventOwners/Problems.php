<?php

declare(strict_types=1);

use App\Events\Problems\ProblemChanged;
use App\Events\Problems\ProblemHandoffAccepted;
use App\Events\Problems\ProblemPreferencesChanged;
use App\Problems\Enums\ProblemTransitionType;
use App\Support\ActorReference;
use Tests\Architecture\Support\EventRole;

/**
 * The events of Problems with their role, owning transition or the files that send them.
 * Each row fact names its owning transition and a sample; every other event names the files that send it.
 * EventProducerTest fails on any producer not listed here.
 */
return [
    ProblemChanged::class => [
        'role' => EventRole::RowFact,
        'owner' => ['Problem::create', 'Problem::saveChange'],
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ProblemChanged('01JPROBLEM0000000000000000', ProblemTransitionType::New, 'A problem'),
    ],
    ProblemPreferencesChanged::class => [
        'role' => EventRole::RowFact,
        'owner' => ['ProblemIgnore::create', 'ProblemIgnore::accept', 'ProblemIgnore::show', 'ProblemAutoFix::create'],
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ProblemPreferencesChanged(ActorReference::forUser('01JOWNER000000000000000000')),
    ],
    ProblemHandoffAccepted::class => [
        'role' => EventRole::CommandFact,
        'migrated' => false,
        'producers' => [
            'app/Problems/Commands/AskAboutProblem/AskAboutProblemHandler.php',
        ],
    ],
];
