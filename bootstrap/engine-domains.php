<?php

declare(strict_types=1);

use Domain\Actors\ActorsDomain;
use Domain\Agents\AgentsDomain;
use Domain\Inboxes\InboxesDomain;
use Domain\Plans\PlansDomain;
use Domain\Rules\RulesDomain;
use Domain\Tasks\TasksDomain;

/*
 * The domains built on the engine, listed by hand: a domain not listed here does not exist for the engine.
 */
return [
    ActorsDomain::class,
    AgentsDomain::class,
    InboxesDomain::class,
    TasksDomain::class,
    PlansDomain::class,
    RulesDomain::class,
];
