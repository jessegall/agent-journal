<?php

declare(strict_types=1);

namespace App\Actors\Contracts;

/**
 * Someone who can act in a request: a user or an agent. The core talks to this, never to a user's or an agent's
 * own class.
 *
 * @deprecated
 */
interface Actor extends ActorIdentity {}
