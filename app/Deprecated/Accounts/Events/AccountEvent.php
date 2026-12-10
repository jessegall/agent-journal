<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Events;

use App\Deprecated\States\Contracts\Events\Event;

/**
 * A fact about accounts, their sign-ins and their use: every event of that subject implements it, so a listener typed on
 * it receives them all.
 *
 * @deprecated
 */
interface AccountEvent extends Event {}
