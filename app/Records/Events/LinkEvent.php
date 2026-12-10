<?php

declare(strict_types=1);

namespace App\Records\Events;

use App\States\Contracts\Events\Event;

/**
 * A fact about links between records: every event of that subject implements it, so a listener typed on it receives them all.
 *
 * @deprecated
 */
interface LinkEvent extends Event {}
