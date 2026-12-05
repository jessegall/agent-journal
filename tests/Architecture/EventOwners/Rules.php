<?php

declare(strict_types=1);

use Domain\Rules\Events\RuleApproved;
use Domain\Rules\Events\RuleRefused;
use Domain\Rules\Events\RuleRemoved;
use Tests\Architecture\Support\EventRole;

/**
 * The events of Rules with their role, owning transition or the files that send them.
 * Each row fact names its owning transition and a sample; every other event names the files that send it.
 * EventProducerTest fails on any producer not listed here.
 */
return [
    RuleApproved::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Rule::approveBy',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new RuleApproved('rule'),
    ],
    RuleRefused::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Rule::deny',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new RuleRefused('rule'),
    ],
    RuleRemoved::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'Rule::remove',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new RuleRemoved('rule'),
    ],
];
