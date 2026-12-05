<?php

declare(strict_types=1);

use App\Actors\ActorReference;
use Domain\Memory\Events\MemoryRevised;
use Domain\Memory\Events\MemorySaved;
use Domain\Memory\Events\MemoryWeighed;
use Tests\Architecture\Support\EventRole;

/**
 * The events of Memory with their role, owning transition or the files that send them.
 * Each row fact names its owning transition and a sample; every other event names the files that send it.
 * EventProducerTest fails on any producer not listed here.
 */
return [
    MemorySaved::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Memory::saveFor',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new MemorySaved('memory', ActorReference::forAgent('01jagentweighed0000000000a'), 1),
    ],
    MemoryRevised::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Memory::revise',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new MemoryRevised('memory', ActorReference::forAgent('01jagentweighed0000000000a'), 1),
    ],
    MemoryWeighed::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Memory::weigh',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new MemoryWeighed('memory', ActorReference::forAgent('01jagentweighed0000000000a'), 1),
    ],
];
