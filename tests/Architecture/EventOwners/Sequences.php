<?php

declare(strict_types=1);

use App\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\States\Data\StackTarget;
use Domain\Sequences\Enums\SequenceRunStatus;
use Domain\Sequences\Events\SequenceChanged;
use Domain\Sequences\Events\SequenceDefined;
use Domain\Sequences\Events\SequenceEnded;
use Domain\Sequences\Events\SequenceStarted;
use Domain\Sequences\Events\SequenceStepEnded;
use Domain\Sequences\Events\SequenceStepReached;
use Domain\Sequences\Events\SequenceWorkAccepted;
use Tests\Architecture\Support\EventRole;

/**
 * The events of Sequences with their role, owning transition or the files that send them.
 * Each row fact names its owning transition and a sample; every other event names the files that send it.
 * EventProducerTest fails on any producer not listed here.
 */
return [
    SequenceDefined::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Sequence::create',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new SequenceDefined('sequence'),
    ],
    SequenceChanged::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Sequence::change',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new SequenceChanged('sequence'),
    ],
    SequenceStarted::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'SequenceRun::startFor',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new SequenceStarted('run', new StackTarget('agent', 'session')),
    ],
    SequenceStepReached::class => [
        'role' => EventRole::RecordFact,
        'owner' => ['SequenceRun::startFor', 'SequenceRun::advance'],
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new SequenceStepReached('run', ActorReference::ofClass(Agent::class, 'agent'), 1),
    ],
    SequenceStepEnded::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'SequenceRun::advance',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new SequenceStepEnded('run', ActorReference::ofClass(Agent::class, 'agent'), 1),
    ],
    SequenceEnded::class => [
        'role' => EventRole::RecordFact,
        'owner' => ['SequenceRun::advance', 'SequenceRun::cancel'],
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new SequenceEnded('run', ActorReference::ofClass(Agent::class, 'agent'), SequenceRunStatus::Finished),
    ],
    SequenceWorkAccepted::class => [
        'role' => EventRole::Request,
        'migrated' => false,
        'builders' => [
            'domain/Sequences/src/Commands/StartSequence/StartSequenceHandler.php',
        ],
    ],
];
