<?php

declare(strict_types=1);

use Domain\Actors\ActorsDomain;
use Domain\Inboxes\InboxesDomain;

/*
 * The domains built on the engine, listed by hand: a domain not listed here does not exist for the engine.
 */
return [
    ActorsDomain::class,
    InboxesDomain::class,
];
