<?php

declare(strict_types=1);

namespace App\Accounts\Events;

use App\Accounts\AccountEntity;
use App\States\Contracts\Events\Event;

/**
 * A fact about accounts, their sign-ins and their use: every event of that subject implements it, so a listener typed on
 * it receives them all.
 */
interface AccountEvent extends AccountEntity, Event {}
